<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\CourseClass;
use App\Models\KurnasCourseScore;
use App\Models\KurnasHomeroomRecord;
use App\Models\KurnasLearningGoal;
use App\Models\KurnasSetting;
use App\Models\SchoolClass;
use App\Models\SchoolIdentity;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EraporBridgeService
{
    protected string $host = '127.0.0.1';
    protected string $port = '54945';
    protected string $database = 'db_neweraporsma';
    protected string $username = 'postgres';
    protected string $password = 'secrets_deveraporsma2025*#rsp';
    protected string $psqlPath = 'C:\\appraporsmaref25\\pgsql\\bin\\psql.exe';
    protected string $pgDumpPath = 'C:\\appraporsmaref25\\pgsql\\bin\\pg_dump.exe';
    protected string $webUrl = 'http://localhost:8239/';

    /**
     * Memeriksa status koneksi ke PostgreSQL dan Web Service e-Rapor SMA lokal.
     */
    public function checkConnection(): array
    {
        $dbStatus = false;
        $dbError = null;
        $dbLatency = 0;

        $start = microtime(true);
        try {
            $cmd = $this->buildPsqlCommand("SELECT count(*) FROM tabel_sekolah;");
            $output = shell_exec($cmd);
            $dbLatency = round((microtime(true) - $start) * 1000, 2);

            if ($output && !str_contains($output, 'FATAL') && !str_contains($output, 'could not connect')) {
                $dbStatus = true;
            } else {
                $dbError = trim($output ?: 'Koneksi ke port 54945 gagal atau timeout.');
            }
        } catch (Exception $e) {
            $dbError = $e->getMessage();
        }

        // Cek web service di port 8239
        $webStatus = false;
        $ch = curl_init($this->webUrl . 'login');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
        $res = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 400) {
            $webStatus = true;
        }

        return [
            'database_connected' => $dbStatus,
            'database_latency_ms' => $dbLatency,
            'database_error' => $dbError,
            'web_service_online' => $webStatus,
            'web_url' => $this->webUrl,
            'host' => $this->host,
            'port' => $this->port,
            'database' => $this->database,
            'user' => $this->username,
        ];
    }

    /**
     * Mengambil statistik jumlah baris dari tabel-tabel utama di e-Rapor SMA (PostgreSQL).
     */
    public function getEraporStats(): array
    {
        $tables = [
            'tabel_sekolah' => 'Sekolah',
            'tabel_ptk' => 'Guru & PTK',
            'tabel_siswa' => 'Peserta Didik / Siswa',
            'tabel_kelas' => 'Rombel / Kelas',
            'tabel_mapel' => 'Mata Pelajaran',
            'tabel_pembelajaran' => 'Pembelajaran (Mapping)',
            'tabel_capaiantp' => 'Tujuan Pembelajaran (TP)',
            'tabel_nilaiakhir' => 'Nilai Akhir Rapor',
            'tabel_deskripsi' => 'Deskripsi Capaian',
            'tabel_cat_wali' => 'Catatan Wali Kelas',
            'tabel_kehadiran' => 'Absensi Siswa',
            'tabel_kenaikan' => 'Kenaikan Kelas',
            'tabel_nilai_ekstra' => 'Nilai Ekstrakurikuler',
            'user_login' => 'Akun Pengguna',
        ];

        $counts = [];
        foreach ($tables as $table => $label) {
            $cmd = $this->buildPsqlCommand("SELECT count(*) FROM \"$table\";");
            $out = trim(shell_exec($cmd) ?? '0');
            // Parse single integer
            if (preg_match('/(\d+)/', $out, $m)) {
                $counts[$table] = [
                    'label' => $label,
                    'count' => (int) $m[1],
                ];
            } else {
                $counts[$table] = [
                    'label' => $label,
                    'count' => 0,
                ];
            }
        }

        return $counts;
    }

    /**
     * Menjalankan query SQL ke database e-Rapor SMA dan mengembalikan array asosiatif JSON.
     */
    public function queryPsqlJson(string $sql): array
    {
        // Wrap with json_agg to get clean JSON from PostgreSQL
        $jsonQuery = "SELECT array_to_json(array_agg(row_to_json(t))) FROM ($sql) t;";
        $cmd = $this->buildPsqlCommand($jsonQuery);
        $output = shell_exec($cmd);

        if (!$output) {
            return [];
        }

        // Clean out header lines from psql
        $lines = explode("\n", $output);
        $dataLines = [];
        $capture = false;
        foreach ($lines as $line) {
            $t = trim($line);
            if (str_starts_with($t, '---')) {
                $capture = true;
                continue;
            }
            if ($capture) {
                if (str_starts_with($t, '(') && str_contains($t, 'row')) {
                    break;
                }
                $dataLines[] = $line;
            }
        }

        $rawJson = trim(implode('', $dataLines));
        if ($rawJson && ($decoded = json_decode($rawJson, true))) {
            return $decoded;
        }

        return [];
    }

    /**
     * Mengimpor data dari e-Rapor SMA (PostgreSQL localhost:54945) ke database Rapor Kurnas SIS-SMA1LE.
     */
    public function importFromErapor(): array
    {
        $log = [];
        $activeYear = AcademicYear::where('is_active', true)->first() ?: AcademicYear::first();
        $academicYearId = $activeYear?->id;
        $setting = KurnasSetting::where('is_active', true)->first();

        // 1. Data Sekolah
        $sekolah = $this->queryPsqlJson("SELECT * FROM tabel_sekolah LIMIT 1");
        if (!empty($sekolah[0])) {
            $s = $sekolah[0];
            $identity = SchoolIdentity::current();
            $identity->update([
                'name' => $s['nama'] ?? $identity->name,
                'npsn' => $s['npsn'] ?? $identity->npsn,
                'nss' => $s['nss'] ?? $identity->nss,
                'address' => $s['alamat'] ?? $identity->address,
                'postal_code' => $s['kd_pos'] ?? $identity->postal_code,
                'phone' => $s['telepon'] ?? $identity->phone,
                'email' => $s['email'] ?? $identity->email,
                'website' => $s['website'] ?? $identity->website,
                'headmaster_name' => $s['nm_kepsek'] ?? $identity->headmaster_name,
                'headmaster_nip' => $s['nip_kepsek'] ?? $identity->headmaster_nip,
            ]);

            if ($setting) {
                $setting->update([
                    'headmaster_name' => $s['nm_kepsek'] ?? $setting->headmaster_name,
                    'headmaster_nip' => $s['nip_kepsek'] ?? $setting->headmaster_nip,
                ]);
            }
            $log[] = "Data Sekolah berhasil disinkronkan: {$s['nama']}";
        }

        // 2. Data Titimangsa / Tanggal Rapor
        $tglRapor = $this->queryPsqlJson("SELECT * FROM tabel_tanggalrapor LIMIT 1");
        if (!empty($tglRapor[0]) && $setting) {
            $tr = $tglRapor[0];
            $setting->update([
                'report_date' => $tr['tanggal_rapor'] ?? $setting->report_date,
                'report_place' => $tr['tempat_rapor'] ?? ($setting->report_place ?: 'Lengkong'),
                'mid_term_report_date' => $tr['tanggal_rapor_pts'] ?? $setting->mid_term_report_date,
            ]);
            $log[] = "Titimangsa Rapor berhasil disinkronkan: {$tr['tanggal_rapor']} di {$tr['tempat_rapor']}";
        }

        // 3. Data Guru & PTK
        $guruList = $this->queryPsqlJson("SELECT * FROM tabel_ptk WHERE soft_delete = 0");
        $guruCount = 0;
        foreach ($guruList as $g) {
            $nip = trim($g['nip'] ?? '');
            $nama = trim($g['nama'] ?? '');
            if (!$nama) continue;

            $teacher = null;
            if ($nip && $nip !== '-') {
                $teacher = Teacher::where('nip', $nip)->first();
            }
            if (!$teacher) {
                $teacher = Teacher::where('name', $nama)->first();
            }

            if (!$teacher) {
                $teacher = Teacher::create([
                    'name' => $nama,
                    'nip' => $nip ?: null,
                    'nuptk' => $g['nuptk'] ?? null,
                    'gender' => ($g['jenis_kelamin'] ?? 'L') == 'P' ? 'P' : 'L',
                    'birth_place' => $g['tempat_lahir'] ?? 'Sukabumi',
                    'birth_date' => $g['tanggal_lahir'] ?? '1985-01-01',
                    'is_active' => true,
                ]);
            } else {
                $teacher->update([
                    'nuptk' => $g['nuptk'] ?? $teacher->nuptk,
                    'gender' => ($g['jenis_kelamin'] ?? 'L') == 'P' ? 'P' : $teacher->gender,
                ]);
            }
            $guruCount++;
        }
        $log[] = "Berhasil menyinkronkan {$guruCount} data Guru/PTK.";

        // 4. Data Rombel / Kelas
        $kelasList = $this->queryPsqlJson("SELECT * FROM tabel_kelas WHERE soft_delete = 0");
        $kelasCount = 0;
        $classIdMap = []; // map rombongan_belajar_id (uuid) => SchoolClass id
        foreach ($kelasList as $k) {
            $namaKelas = trim($k['nama'] ?? '');
            if (!$namaKelas) continue;

            $tingkat = $k['tingkat_pendidikan_id'] ?? 10;
            $grade = match ((int) $tingkat) {
                10 => 'X',
                11 => 'XI',
                12 => 'XII',
                default => 'X',
            };

            $schoolClass = SchoolClass::where('name', $namaKelas)->first();
            if (!$schoolClass) {
                $schoolClass = SchoolClass::create([
                    'name' => $namaKelas,
                    'grade' => $grade,
                    'academic_year_id' => $academicYearId,
                ]);
            }

            // Assign walas if ptk_id matches
            if (!empty($k['ptk_id'])) {
                $ptkUuid = $k['ptk_id'];
                $ptkRow = $this->queryPsqlJson("SELECT nama, nip FROM tabel_ptk WHERE ptk_id = '$ptkUuid' LIMIT 1");
                if (!empty($ptkRow[0])) {
                    $ptkNama = $ptkRow[0]['nama'];
                    $t = Teacher::where('name', $ptkNama)->first();
                    if ($t) {
                        $schoolClass->update(['teacher_id' => $t->id]);
                    }
                }
            }

            if (!empty($k['rombongan_belajar_id'])) {
                $classIdMap[$k['rombongan_belajar_id']] = $schoolClass->id;
            }
            $kelasCount++;
        }
        $log[] = "Berhasil menyinkronkan {$kelasCount} data Rombongan Belajar / Kelas.";

        // 5. Data Mata Pelajaran
        $mapelList = $this->queryPsqlJson("SELECT * FROM tabel_mapel");
        $mapelCount = 0;
        $mapelIdMap = []; // mata_pelajaran_id => Subject id
        foreach ($mapelList as $m) {
            $namaMapel = trim($m['nama'] ?? '');
            if (!$namaMapel) continue;

            $subject = Subject::where('name', $namaMapel)->first();
            if (!$subject) {
                $code = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $namaMapel), 0, 8));
                $subject = Subject::create([
                    'name' => $namaMapel,
                    'code' => $code,
                    'category' => 'Wajib',
                ]);
            }

            if (!empty($m['mata_pelajaran_id'])) {
                $mapelIdMap[$m['mata_pelajaran_id']] = $subject->id;
            }
            $mapelCount++;
        }
        $log[] = "Berhasil menyinkronkan {$mapelCount} data Mata Pelajaran.";

        // 6. Data Siswa
        $siswaList = $this->queryPsqlJson("SELECT * FROM tabel_siswa WHERE soft_delete = 0 LIMIT 1000");
        $siswaCount = 0;
        $siswaIdMap = []; // peserta_didik_id => Student id
        foreach ($siswaList as $s) {
            $nis = trim($s['nis'] ?? '');
            $nisn = trim($s['nisn'] ?? '');
            $nama = trim($s['nm_siswa'] ?? '');
            if (!$nama) continue;

            $student = null;
            if ($nisn && $nisn !== '-') {
                $student = Student::where('nisn', $nisn)->first();
            }
            if (!$student && $nis && $nis !== '-') {
                $student = Student::where('nis', $nis)->first();
            }
            if (!$student) {
                $student = Student::where('name', $nama)->first();
            }

            if (!$student) {
                $student = Student::create([
                    'name' => $nama,
                    'nis' => $nis ?: null,
                    'nisn' => $nisn ?: null,
                    'gender' => ($s['jenis_kelamin'] ?? 'L') == 'P' ? 'P' : 'L',
                    'birth_place' => $s['tempat_lahir'] ?? 'Sukabumi',
                    'birth_date' => $s['tanggal_lahir'] ?? '2008-01-01',
                    'religion' => $s['agama'] ?? 'Islam',
                    'address' => $s['alamat_siswa'] ?? '-',
                    'phone' => $s['telepon_siswa'] ?? null,
                    'status' => 'active',
                ]);
            }

            if (!empty($s['peserta_didik_id'])) {
                $siswaIdMap[$s['peserta_didik_id']] = $student->id;
            }
            $siswaCount++;
        }
        $log[] = "Berhasil menyinkronkan {$siswaCount} data Peserta Didik / Siswa.";

        // 7. Data Anggota Rombel (Penempatan Kelas Siswa)
        $anggotarombel = $this->queryPsqlJson("SELECT peserta_didik_id, rombongan_belajar_id FROM tabel_anggotakelas WHERE soft_delete = 0");
        $placedCount = 0;
        foreach ($anggotarombel as $ar) {
            $pId = $ar['peserta_didik_id'] ?? null;
            $rId = $ar['rombongan_belajar_id'] ?? null;
            if ($pId && $rId && isset($siswaIdMap[$pId]) && isset($classIdMap[$rId])) {
                Student::where('id', $siswaIdMap[$pId])->update([
                    'school_class_id' => $classIdMap[$rId],
                ]);
                $placedCount++;
            }
        }
        $log[] = "Berhasil menempatkan {$placedCount} siswa ke dalam rombel kelas yang sesuai.";

        // 8. Data Pembelajaran (CourseClass)
        $pembelajaranList = $this->queryPsqlJson("SELECT * FROM tabel_pembelajaran WHERE soft_delete = 0");
        $courseClassMap = []; // pembelajaran_id => CourseClass id
        $courseCount = 0;
        foreach ($pembelajaranList as $p) {
            $pId = $p['pembelajaran_id'] ?? null;
            $rId = $p['rombongan_belajar_id'] ?? null;
            $mId = $p['mata_pelajaran_id'] ?? null;
            $ptkId = $p['ptk_id'] ?? null;

            if ($rId && $mId && isset($classIdMap[$rId]) && isset($mapelIdMap[$mId])) {
                $schoolClassId = $classIdMap[$rId];
                $subjectId = $mapelIdMap[$mId];

                // Cari guru pengampu
                $teacherId = null;
                if ($ptkId) {
                    $ptkRow = $this->queryPsqlJson("SELECT nama FROM tabel_ptk WHERE ptk_id = '$ptkId' LIMIT 1");
                    if (!empty($ptkRow[0])) {
                        $t = Teacher::where('name', $ptkRow[0]['nama'])->first();
                        $teacherId = $t?->id;
                    }
                }

                $courseClass = CourseClass::where([
                    'school_class_id' => $schoolClassId,
                    'subject_id' => $subjectId,
                    'academic_year_id' => $academicYearId,
                ])->first();

                if (!$courseClass) {
                    $courseClass = CourseClass::create([
                        'school_class_id' => $schoolClassId,
                        'subject_id' => $subjectId,
                        'teacher_id' => $teacherId,
                        'academic_year_id' => $academicYearId,
                        'semester' => $setting?->semester ?: '1',
                    ]);
                } else if ($teacherId && !$courseClass->teacher_id) {
                    $courseClass->update(['teacher_id' => $teacherId]);
                }

                if ($pId) {
                    $courseClassMap[$pId] = $courseClass->id;
                }
                $courseCount++;
            }
        }
        $log[] = "Berhasil menyinkronkan {$courseCount} data Pembelajaran (Guru-Mapel-Kelas).";

        // 9. Tujuan Pembelajaran (TP & CP)
        $tpList = $this->queryPsqlJson("SELECT * FROM tabel_capaiantp WHERE status = 1");
        $tpCount = 0;
        foreach ($tpList as $tp) {
            $mId = $tp['mata_pelajaran_id'] ?? null;
            if ($mId && isset($mapelIdMap[$mId])) {
                $subjectId = $mapelIdMap[$mId];
                $code = $tp['kd_kompetensi'] ?? 'TP';
                $desc = $tp['kompetensi'] ?? '';
                $summary = $tp['ringkasan_kompetensi'] ?? null;
                $tingkat = (int) ($tp['tingkat_pendidikan_id'] ?? 10);
                $grade = match ($tingkat) {
                    10 => 'X',
                    11 => 'XI',
                    12 => 'XII',
                    default => 'X',
                };
                $fase = $grade === 'X' ? 'E' : 'F';

                $goal = KurnasLearningGoal::firstOrCreate(
                    [
                        'subject_id' => $subjectId,
                        'code' => $code,
                        'grade' => $grade,
                    ],
                    [
                        'description' => $desc,
                        'competency_summary' => $summary,
                        'fase' => $fase,
                        'semester' => (string) ($tp['semester'] ?? 1),
                        'is_active' => true,
                    ]
                );
                $tpCount++;
            }
        }
        $log[] = "Berhasil menyinkronkan {$tpCount} data Tujuan Pembelajaran (TP/CP).";

        // 10. Nilai Akhir & Deskripsi Capaian
        $nilaiList = $this->queryPsqlJson("
            SELECT na.peserta_didik_id, na.pembelajaran_id, na.nilai_peng, na.nilai_pts,
                   d.deskripsi AS desk_optimal, d.deskripsi1 AS desk_perlu
            FROM tabel_nilaiakhir na
            LEFT JOIN tabel_deskripsi d 
              ON na.peserta_didik_id = d.peserta_didik_id AND na.pembelajaran_id = d.pembelajaran_id
            LIMIT 5000
        ");
        $scoreCount = 0;
        foreach ($nilaiList as $n) {
            $pId = $n['pembelajaran_id'] ?? null;
            $sId = $n['peserta_didik_id'] ?? null;

            if ($pId && $sId && isset($courseClassMap[$pId]) && isset($siswaIdMap[$sId])) {
                $courseClassId = $courseClassMap[$pId];
                $studentId = $siswaIdMap[$sId];
                $finalScore = (float) ($n['nilai_peng'] ?? 0);
                $midScore = isset($n['nilai_pts']) && $n['nilai_pts'] !== null ? (float) $n['nilai_pts'] : null;

                KurnasCourseScore::updateOrCreate(
                    [
                        'course_class_id' => $courseClassId,
                        'student_id' => $studentId,
                        'semester' => $setting?->semester ?: '1',
                    ],
                    [
                        'academic_year_id' => $academicYearId,
                        'score' => $finalScore,
                        'mid_term_score' => $midScore,
                        'optimal_description' => $n['desk_optimal'] ?? null,
                        'improvement_description' => $n['desk_perlu'] ?? null,
                        'full_description' => trim(($n['desk_optimal'] ?? '') . ' ' . ($n['desk_perlu'] ?? '')),
                    ]
                );
                $scoreCount++;
            }
        }
        $log[] = "Berhasil menyinkronkan {$scoreCount} rekaman Nilai Rapor Akhir & Deskripsi Siswa.";

        // 11. Kehadiran, Catatan Walas & Kenaikan
        $waliList = $this->queryPsqlJson("
            SELECT k.peserta_didik_id, k.rombongan_belajar_id, k.sakit, k.izin, k.tanpa_keterangan,
                   cw.deskripsi AS catatan_walas, cw.deskripsi1 AS deskripsi_sikap,
                   kn.kenaikan, kn.tingkat
            FROM tabel_kehadiran k
            LEFT JOIN tabel_cat_wali cw ON k.peserta_didik_id = cw.peserta_didik_id
            LEFT JOIN tabel_kenaikan kn ON k.peserta_didik_id = kn.peserta_didik_id
            LIMIT 2000
        ");
        $walasCount = 0;
        foreach ($waliList as $w) {
            $sId = $w['peserta_didik_id'] ?? null;
            $rId = $w['rombongan_belajar_id'] ?? null;

            if ($sId && isset($siswaIdMap[$sId])) {
                $studentId = $siswaIdMap[$sId];
                $schoolClassId = isset($classIdMap[$rId]) ? $classIdMap[$rId] : Student::find($studentId)?->school_class_id;

                if ($schoolClassId) {
                    $statusPromo = null;
                    if (isset($w['kenaikan'])) {
                        $statusPromo = match ((int) $w['kenaikan']) {
                            1 => 'NAIK',
                            2 => 'TINGGAL',
                            3 => 'LULUS',
                            4 => 'TIDAK_LULUS',
                            default => null,
                        };
                    }

                    KurnasHomeroomRecord::updateOrCreate(
                        [
                            'student_id' => $studentId,
                            'academic_year_id' => $academicYearId,
                            'semester' => $setting?->semester ?: '1',
                        ],
                        [
                            'school_class_id' => $schoolClassId,
                            'sick' => (int) ($w['sakit'] ?? 0),
                            'permission' => (int) ($w['izin'] ?? 0),
                            'absent' => (int) ($w['tanpa_keterangan'] ?? 0),
                            'note' => $w['catatan_walas'] ?? null,
                            'attitude_description' => $w['deskripsi_sikap'] ?? null,
                            'status_promotion' => $statusPromo,
                        ]
                    );
                    $walasCount++;
                }
            }
        }
        $log[] = "Berhasil menyinkronkan {$walasCount} data Wali Kelas (Kehadiran, Catatan Walas, Kenaikan Kelas).";

        return [
            'success' => true,
            'message' => 'Proses sinkronisasi dan restore data dari e-Rapor SMA berhasil diselesaikan!',
            'logs' => $log,
            'counts' => [
                'teachers' => $guruCount,
                'classes' => $kelasCount,
                'subjects' => $mapelCount,
                'students' => $siswaCount,
                'courses' => $courseCount,
                'scores' => $scoreCount,
                'homeroom' => $walasCount,
            ]
        ];
    }

    /**
     * Mengirim data dari Rapor Kurnas SIS-SMA1LE ke e-Rapor SMA (PostgreSQL localhost:54945).
     */
    public function exportToErapor(): array
    {
        $log = [];
        $activeSetting = KurnasSetting::where('is_active', true)->first();
        $academicYearId = $activeSetting?->academic_year_id;

        // 1. Update data sekolah di PostgreSQL
        $school = SchoolIdentity::current();
        $cleanSchoolName = addslashes($school->name);
        $cleanNpsn = addslashes($school->npsn);
        $cleanKepsek = addslashes($school->headmaster_name);
        $cleanNip = addslashes($school->headmaster_nip);
        $cleanAlamat = addslashes($school->address);

        $sqlUpdateSchool = "
            UPDATE tabel_sekolah 
            SET nama = '$cleanSchoolName', npsn = '$cleanNpsn', nm_kepsek = '$cleanKepsek', 
                nip_kepsek = '$cleanNip', alamat = '$cleanAlamat';
        ";
        $this->execPsql($sqlUpdateSchool);
        $log[] = "Data Sekolah diperbarui di database e-Rapor SMA.";

        // 2. Update Titimangsa
        if ($activeSetting && $activeSetting->report_date) {
            $tglRapor = $activeSetting->report_date->format('Y-m-d');
            $tempat = addslashes($activeSetting->report_place ?: 'Lengkong');
            $tglPts = $activeSetting->mid_term_report_date ? $activeSetting->mid_term_report_date->format('Y-m-d') : $tglRapor;

            $sqlTgl = "
                UPDATE tabel_tanggalrapor 
                SET tanggal_rapor = '$tglRapor', tempat_rapor = '$tempat', tanggal_rapor_pts = '$tglPts';
            ";
            $this->execPsql($sqlTgl);
            $log[] = "Titimangsa Rapor diperbarui: $tglRapor di $tempat.";
        }

        // 3. Update Nilai Akhir & Deskripsi Siswa dari Rapor Kurnas
        $scores = KurnasCourseScore::with(['courseClass.subject', 'courseClass.schoolClass', 'student'])
            ->whereNotNull('score')
            ->get();

        $updatedScores = 0;
        foreach ($scores as $scoreItem) {
            $nisn = $scoreItem->student?->nisn;
            $nis = $scoreItem->student?->nis;
            $namaSiswa = addslashes($scoreItem->student?->name ?? '');
            $namaMapel = addslashes($scoreItem->courseClass?->subject?->name ?? '');
            $namaKelas = addslashes($scoreItem->courseClass?->schoolClass?->name ?? '');

            if (!$namaSiswa || !$namaMapel || !$namaKelas) continue;

            $scoreVal = (float) $scoreItem->score;
            $midVal = $scoreItem->mid_term_score !== null ? (float) $scoreItem->mid_term_score : 'NULL';
            $optDesc = addslashes($scoreItem->optimal_description ?: '');
            $impDesc = addslashes($scoreItem->improvement_description ?: '');

            // Cari UUID di PostgreSQL
            $sqlSync = "
                DO \$\$
                DECLARE
                    v_pd_id uuid;
                    v_rombel_id uuid;
                    v_mapel_id integer;
                    v_pemb_id uuid;
                BEGIN
                    SELECT peserta_didik_id INTO v_pd_id FROM tabel_siswa 
                    WHERE (nisn = '$nisn' OR nis = '$nis' OR nm_siswa ILIKE '$namaSiswa') LIMIT 1;

                    SELECT rombongan_belajar_id INTO v_rombel_id FROM tabel_kelas 
                    WHERE nama ILIKE '$namaKelas' LIMIT 1;

                    SELECT mata_pelajaran_id INTO v_mapel_id FROM tabel_mapel 
                    WHERE nama ILIKE '$namaMapel' LIMIT 1;

                    IF v_rombel_id IS NOT NULL AND v_mapel_id IS NOT NULL THEN
                        SELECT pembelajaran_id INTO v_pemb_id FROM tabel_pembelajaran 
                        WHERE rombongan_belajar_id = v_rombel_id AND mata_pelajaran_id = v_mapel_id LIMIT 1;

                        IF v_pd_id IS NOT NULL AND v_pemb_id IS NOT NULL THEN
                            -- Update nilai akhir
                            UPDATE tabel_nilaiakhir 
                            SET nilai_peng = $scoreVal, nilai_pts = $midVal 
                            WHERE peserta_didik_id = v_pd_id AND pembelajaran_id = v_pemb_id;

                            -- Update deskripsi
                            UPDATE tabel_deskripsi 
                            SET deskripsi = '$optDesc', deskripsi1 = '$impDesc' 
                            WHERE peserta_didik_id = v_pd_id AND pembelajaran_id = v_pemb_id;
                        END IF;
                    END IF;
                END \$\$;
            ";

            $this->execPsql($sqlSync);
            $updatedScores++;
        }
        $log[] = "Berhasil menyinkronkan {$updatedScores} nilai akhir siswa ke tabel e-Rapor SMA.";

        // 4. Update Kehadiran & Catatan Wali Kelas
        $homeroomRecords = KurnasHomeroomRecord::with(['student', 'schoolClass'])->get();
        $updatedHomeroom = 0;
        foreach ($homeroomRecords as $hr) {
            $nisn = $hr->student?->nisn;
            $nis = $hr->student?->nis;
            $namaSiswa = addslashes($hr->student?->name ?? '');
            $sick = (int) $hr->sick;
            $perm = (int) $hr->permission;
            $abs = (int) $hr->absent;
            $note = addslashes($hr->note ?: '');
            $attDesc = addslashes($hr->attitude_description ?: '');

            $sqlWali = "
                DO \$\$
                DECLARE
                    v_pd_id uuid;
                BEGIN
                    SELECT peserta_didik_id INTO v_pd_id FROM tabel_siswa 
                    WHERE (nisn = '$nisn' OR nis = '$nis' OR nm_siswa ILIKE '$namaSiswa') LIMIT 1;

                    IF v_pd_id IS NOT NULL THEN
                        UPDATE tabel_kehadiran 
                        SET sakit = $sick, izin = $perm, tanpa_keterangan = $abs 
                        WHERE peserta_didik_id = v_pd_id;

                        UPDATE tabel_cat_wali 
                        SET deskripsi = '$note', deskripsi1 = '$attDesc' 
                        WHERE peserta_didik_id = v_pd_id;
                    END IF;
                END \$\$;
            ";

            $this->execPsql($sqlWali);
            $updatedHomeroom++;
        }
        $log[] = "Berhasil menyinkronkan {$updatedHomeroom} absensi & catatan wali kelas ke e-Rapor SMA.";

        return [
            'success' => true,
            'message' => 'Seluruh data Rapor Kurnas berhasil diekspor dan disinkronkan ke aplikasi e-Rapor SMA lokal!',
            'logs' => $log,
            'updated_scores' => $updatedScores,
            'updated_homeroom' => $updatedHomeroom,
        ];
    }

    /**
     * Menghasilkan file dump SQL langsung dari database PostgreSQL e-Rapor SMA.
     */
    public function dumpSqlBackup(): string
    {
        $backupDir = storage_path('app/backup_erapor');
        if (!File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $filename = 'erapor_sma_backup_' . date('Ymd_His') . '.sql';
        $fullPath = $backupDir . '/' . $filename;

        $cmd = "set PGPASSWORD={$this->password}&& \"{$this->pgDumpPath}\" -h {$this->host} -p {$this->port} -U {$this->username} -d {$this->database} --clean --if-exists -f \"$fullPath\"";
        shell_exec($cmd);

        if (!File::exists($fullPath) || File::size($fullPath) === 0) {
            throw new Exception("Gagal mengeksekusi pg_dump untuk membuat backup SQL.");
        }

        return $fullPath;
    }

    /**
     * Mengambil file paket .xsp terakhir dari folder e-Rapor SMA atau membuat bundle zip .xsp.
     */
    public function getLatestXspBackup(): string
    {
        $bcFileDir = 'C:\\appraporsmaref25\\wwwroot\\public\\bcfile';
        if (File::exists($bcFileDir)) {
            $files = File::glob($bcFileDir . '/*.xsp');
            if (!empty($files)) {
                // Return latest modified
                usort($files, function ($a, $b) {
                    return filemtime($b) - filemtime($a);
                });
                return $files[0];
            }
        }

        // Jika belum ada .xsp di bcfile, kita buat dari dump SQL
        $sqlPath = $this->dumpSqlBackup();
        $xspPath = str_replace('.sql', '.xsp', $sqlPath);
        
        // Buat ZIP menggunakan tar.exe
        $cmd = "tar -cf \"$xspPath\" -C \"" . dirname($sqlPath) . "\" \"" . basename($sqlPath) . "\"";
        shell_exec($cmd);

        return $xspPath;
    }

    /**
     * Me-restore database dari file SQL atau file .xsp yang diupload.
     */
    public function restoreFromFile(string $uploadedFilePath): array
    {
        $ext = strtolower(pathinfo($uploadedFilePath, PATHINFO_EXTENSION));

        if ($ext === 'sql') {
            $cmd = "set PGPASSWORD={$this->password}&& \"{$this->psqlPath}\" -h {$this->host} -p {$this->port} -U {$this->username} -d {$this->database} -f \"$uploadedFilePath\"";
            $output = shell_exec($cmd);

            // Setelah restore ke PostgreSQL, jalankan sinkronisasi internal ke Rapor Kurnas
            $syncResult = $this->importFromErapor();

            return [
                'success' => true,
                'message' => 'File SQL backup berhasil dipulihkan ke e-Rapor SMA dan Rapor Kurnas!',
                'import_logs' => $syncResult['logs'] ?? [],
            ];
        }

        if ($ext === 'xsp' || $ext === 'zip') {
            $tempExtractDir = storage_path('app/temp_restore_' . time());
            File::makeDirectory($tempExtractDir, 0755, true);

            $cmd = "tar -xf \"$uploadedFilePath\" -C \"$tempExtractDir\"";
            shell_exec($cmd);

            // Cari file SQL di dalam hasil ekstrak
            $sqlFiles = File::glob($tempExtractDir . '/*.sql');
            if (!empty($sqlFiles)) {
                $targetSql = $sqlFiles[0];
                $cmd = "set PGPASSWORD={$this->password}&& \"{$this->psqlPath}\" -h {$this->host} -p {$this->port} -U {$this->username} -d {$this->database} -f \"$targetSql\"";
                shell_exec($cmd);
            }

            File::deleteDirectory($tempExtractDir);
            $syncResult = $this->importFromErapor();

            return [
                'success' => true,
                'message' => 'File .xsp e-Rapor SMA berhasil diekstrak dan dipulihkan!',
                'import_logs' => $syncResult['logs'] ?? [],
            ];
        }

        throw new Exception("Format file tidak didukung. Harap upload file .sql atau .xsp resmi e-Rapor SMA.");
    }

    /**
     * Membangun string command psql dengan password environment.
     */
    protected function buildPsqlCommand(string $sqlQuery): string
    {
        $escapedQuery = str_replace('"', '\"', $sqlQuery);
        return "set PGPASSWORD={$this->password}&& \"{$this->psqlPath}\" -h {$this->host} -p {$this->port} -U {$this->username} -d {$this->database} -c \"$escapedQuery\"";
    }

    /**
     * Menjalankan string SQL statement langsung ke PostgreSQL.
     */
    protected function execPsql(string $sql): ?string
    {
        return shell_exec($this->buildPsqlCommand($sql));
    }
}
