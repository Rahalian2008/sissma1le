<?php

namespace App\Services;

use App\Models\Extracurricular;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;

class ExtracurricularSyncService
{
    /**
     * Definisi master 12 Ekstrakurikuler Aktif SMAN 1 Lengkong
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getExtracurricularDefinitions(): array
    {
        return [
            'Pramuka' => [
                'code' => 'EKS-PRM',
                'name' => 'Pramuka',
                'category' => 'Kepanduan & Bela Negara',
                'pembinas' => ['Melisa Irvianti, S.Pd.', 'Sujandi, S.Sos.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Lapangan SMAN 1 Lengkong',
                'target_codes' => ['EKS-PRM'],
            ],
            'PMR' => [
                'code' => 'EKS-PMR',
                'name' => 'Palang Merah Remaja (PMR)',
                'category' => 'Kepanduan & Bela Negara',
                'pembinas' => ['Neng Siti Irma Yulia, S.Pd.'],
                'schedule_day' => 'Jumat',
                'start_time' => '11:00:00',
                'end_time' => '17:30:00',
                'location' => 'Ruang UKS',
                'target_codes' => ['EKS-PMR'],
            ],
            'Futsal' => [
                'code' => 'EKS-FUT',
                'name' => 'Futsal',
                'category' => 'Olahraga & Bela Diri',
                'pembinas' => ['Dery Nurmansyah, S.Pd.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Lapangan Olahraga',
                'target_codes' => ['EKS-FUT'],
            ],
            'Voley Ball' => [
                'code' => 'EKS-VL',
                'name' => 'Volley Ball',
                'category' => 'Olahraga & Bela Diri',
                'pembinas' => ['Muhyidin Abdurrasyid, S.Pd.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Lapangan Voli',
                'target_codes' => ['EKS-VL'],
            ],
            'Papkas' => [
                'code' => 'EKS-PK',
                'name' => 'Papkhas',
                'category' => 'Kepanduan & Bela Negara',
                'pembinas' => ['Eni Rahayu, S.Pd.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Lapangan Upacara',
                'target_codes' => ['EKS-PK'],
            ],
            'Marching Band' => [
                'code' => 'EKS-MARC',
                'name' => 'Marching Band',
                'category' => 'Seni, Musik & Budaya',
                'pembinas' => ['Restu, S.Pd.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Studio Musik & Lapangan',
                'target_codes' => ['EKS-MARC'],
            ],
            'DKS' => [
                'code' => 'EKS-DKS',
                'name' => 'DKs-Art (Dekorasi & Seni)',
                'category' => 'Akademik & Sains',
                'pembinas' => ['Ata Sri Mulyanti, S.Pd.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Ruang Seni & Budaya',
                'target_codes' => ['EKS-DKS'],
            ],
            'Band' => [
                'code' => 'EKS-bd',
                'name' => 'Band',
                'category' => 'Seni, Musik & Budaya',
                'pembinas' => ['Ilham Maulana, S.Pd.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Studio Musik Band',
                'target_codes' => ['EKS-bd', 'EKS-BAND'],
            ],
            'Seni Tradisional' => [
                'code' => 'EKS-ST',
                'name' => 'Seni Tradisional',
                'category' => 'Seni, Musik & Budaya',
                'pembinas' => ['Ilham Maulana, S.Pd.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Ruang Karawitan & Kesenian Tradisional',
                'target_codes' => ['EKS-ST', 'EKS-BAND'],
            ],
            'Irma' => [
                'code' => 'EKS-IRMA',
                'name' => 'Ikatan Remaja Masjid (IRMA)',
                'category' => 'Keagamaan & Rohani',
                'pembinas' => ['Bahrul Ulum, S.S.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Masjid Sekolah SMAN 1 Lengkong',
                'target_codes' => ['EKS-IRMA'],
            ],
            'KIR' => [
                'code' => 'EKS-KIR',
                'name' => 'Karya Ilmiah Remaja (KIR)',
                'category' => 'Akademik & Sains',
                'pembinas' => ['Ai Kartini, S.Pd.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Laboratorium IPA',
                'target_codes' => ['EKS-KIR'],
            ],
            'Computer Club' => [
                'code' => 'EKS-CC',
                'name' => 'Computer Club',
                'category' => 'Teknologi & Multimedia',
                'pembinas' => ['Burhanudin Yusuf, S.Kom.', 'Rahmat Hidayat, S.Kom.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Laboratorium Komputer',
                'target_codes' => ['EKS-CC'],
            ],
        ];
    }

    /**
     * Normalisasi nama string untuk pemadanan
     */
    public static function cleanName(string $name): string
    {
        $clean = str_replace('.', ' ', $name);
        $clean = preg_replace('/[^a-zA-Z0-9\s]/', ' ', $clean);
        $clean = preg_replace('/\s+/', ' ', $clean);

        return trim(strtoupper($clean));
    }

    /**
     * Jalankan Sinkronisasi Penuh Ekstrakurikuler & 558 Anggota Aktif Terverifikasi Dapodik
     *
     * @return array<string, mixed>
     */
    public static function syncAll(): array
    {
        $csvPath = database_path('data/ekskul_clean_2026.csv');
        if (! file_exists($csvPath)) {
            return [
                'success' => false,
                'message' => "Berkas data CSV {$csvPath} tidak ditemukan.",
                'total_input' => 0,
                'total_matched' => 0,
                'summary' => [],
            ];
        }

        $lines = file($csvPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (empty($lines)) {
            return [
                'success' => false,
                'message' => 'Berkas data CSV kosong.',
                'total_input' => 0,
                'total_matched' => 0,
                'summary' => [],
            ];
        }

        // Hapus header CSV
        array_shift($lines);

        $allStudents = Student::all(['id', 'name', 'nisn', 'current_rombel']);
        $allTeachers = Teacher::all(['id', 'name', 'nip']);
        $ekskulDefs = self::getExtracurricularDefinitions();

        // Special roles untuk Pramuka
        $pramukaRoles = [
            'AKHDAN RAFA WIJAYA' => 'Penegak Bantara',
            'AKMAL MAULANA JUSUF' => 'Penegak Bantara',
            'ALFACHRIE REYFAN ISKANDAR' => 'Penegak Bantara',
            'ALVINO DEANNOVA' => 'Penegak Bantara',
            'DESTI RAHMAWATI' => 'Penegak Bantara',
            'DIMAS SAPUTRA' => 'Penegak Bantara',
            'DIRA AYUNIAR' => 'Penegak Bantara',
            'ELROSS DWIYAN' => 'Penegak Bantara',
            'GALANG' => 'Penegak Bantara',
            'GERRARD IDEN ISKANDAR' => 'Penegak Bantara',
            'GITA KESYA ANGGRAENI' => 'Penegak Bantara',
            'HELGA ARVIDA HANJANI' => 'Penegak Bantara',
            'IRHAM MAULANA' => 'Penegak Bantara',
            'KALILA FEBRIYANTI' => 'Penegak Bantara',
            'KEYLA OKTAVIANI RAHAYU' => 'Penegak Bantara',
            'M PAJAR MAULANA' => 'Penegak Bantara',
            'M RAFLI ALDIANSYAH' => 'Penegak Bantara',
            'MARISA' => 'Penegak Bantara',
            'REZEL AMALFI AHMAD' => 'Penegak Bantara',
            'UJANG SIROZ' => 'Anggota Baru',
            'VIER DAVA KUSWARA' => 'Anggota Baru',
            'VIRA PUSPITA' => 'Anggota Baru',
            'ZULFA SYEIRA MAULIDA' => 'Anggota Baru',
        ];

        // 1. Pastikan setiap Ekstrakurikuler terdaftar dan memiliki Pembina resmi
        $ekskulModelsByCode = [];
        foreach ($ekskulDefs as $key => $def) {
            foreach ($def['target_codes'] as $code) {
                if (isset($ekskulModelsByCode[$code])) {
                    continue;
                }

                $pembinaFirst = $def['pembinas'][0] ?? null;
                $mainTeacher = null;
                if ($pembinaFirst) {
                    $cleanP = preg_replace('/,.*$/', '', $pembinaFirst);
                    $mainTeacher = $allTeachers->first(fn ($t) => str_contains($t->name, $cleanP));
                }

                $name = ($code === 'EKS-BAND') ? 'Doremi Band & Karawitan' : $def['name'];
                $cat = ($code === 'EKS-BAND') ? 'Seni, Musik & Budaya' : $def['category'];

                $e = Extracurricular::firstOrNew(['code' => $code]);
                $e->name = $name;
                $e->category = $cat;
                $e->teacher_id = $mainTeacher?->id;
                $e->schedule_day = $e->schedule_day ?: ($def['schedule_day'] ?? 'Jumat');
                $e->start_time = $e->start_time ?: ($def['start_time'] ?? '14:00:00');
                $e->end_time = $e->end_time ?: ($def['end_time'] ?? '17:30:00');
                $e->location = $e->location ?: ($def['location'] ?? 'Area SMAN 1 Lengkong');
                $e->is_active = true;
                $e->save();

                // Hubungkan guru pembina ke pivot extracurricular_teacher
                foreach ($def['pembinas'] as $idx => $pName) {
                    $cleanP = preg_replace('/,.*$/', '', $pName);
                    $t = $allTeachers->first(fn ($teach) => str_contains($teach->name, $cleanP));
                    if ($t) {
                        DB::table('extracurricular_teacher')->updateOrInsert(
                            [
                                'extracurricular_id' => $e->id,
                                'teacher_id' => $t->id,
                            ],
                            [
                                'role' => ($idx === 0) ? 'Pembina Utama' : 'Pembina Pendamping',
                                'updated_at' => now(),
                                'created_at' => now(),
                            ]
                        );
                    }
                }

                $ekskulModelsByCode[$code] = $e;
            }
        }

        // 2. Bersihkan anggota lama dari ekskul aktif ini agar data bersih dari siswa lulus/alumni
        $activeEkskulIds = collect($ekskulModelsByCode)->pluck('id')->all();
        DB::table('extracurricular_student')->whereIn('extracurricular_id', $activeEkskulIds)->delete();

        // 3. Masukkan 558 peserta terverifikasi ke pivot extracurricular_student
        $natasyaDksCount = 0;
        $totalInput = count($lines);
        $totalMatched = 0;
        $summary = [];

        foreach ($lines as $line) {
            $row = str_getcsv($line);
            if (count($row) < 4) {
                continue;
            }

            $no = $row[0];
            $rawName = trim($row[1]);
            $rombel = trim($row[2]);
            $ekskulName = trim($row[3]);

            $def = $ekskulDefs[$ekskulName] ?? null;
            if (! $def) {
                continue;
            }

            $cleanInput = self::cleanName($rawName);

            // Penanganan nama siswa ganda / ambiguitas khusus
            $selected = null;
            if ($cleanInput === 'NATASYA') {
                if ($ekskulName === 'PMR') {
                    $selected = $allStudents->firstWhere('id', 457); // XII Merdeka 3
                } elseif ($ekskulName === 'DKS') {
                    $natasyaDksCount++;
                    $selected = ($natasyaDksCount === 1) ? $allStudents->firstWhere('id', 458) : $allStudents->firstWhere('id', 457);
                } elseif ($ekskulName === 'Computer Club') {
                    $selected = $allStudents->firstWhere('id', 457); // XII Merdeka 3
                }
            } elseif ($cleanInput === 'SAKILA') {
                if ($ekskulName === 'Futsal') {
                    $selected = $allStudents->firstWhere('id', 639); // XII Merdeka 6
                } else {
                    $selected = $allStudents->firstWhere('id', 640); // XI Merdeka 8
                }
            } elseif ($cleanInput === 'FITRI') {
                if ($ekskulName === 'Marching Band') {
                    $selected = $allStudents->firstWhere('id', 210); // XI Merdeka 5
                } else {
                    $selected = $allStudents->firstWhere('id', 209); // XI Merdeka 2
                }
            }

            if (! $selected) {
                $candidates = $allStudents->filter(function ($s) use ($cleanInput) {
                    return self::cleanName($s->name) === $cleanInput;
                });

                if ($candidates->isEmpty()) {
                    $candidates = $allStudents->filter(function ($s) use ($cleanInput) {
                        $sClean = self::cleanName($s->name);
                        if (str_contains($sClean, $cleanInput) || str_contains($cleanInput, $sClean)) {
                            return true;
                        }
                        similar_text($cleanInput, $sClean, $pct);

                        return $pct >= 85;
                    });
                }

                if ($candidates->count() === 1) {
                    $selected = $candidates->first();
                } elseif ($candidates->count() > 1) {
                    $cleanRombel = self::cleanName($rombel);
                    foreach ($candidates as $cand) {
                        $candRombel = self::cleanName($cand->current_rombel ?? '');
                        if (! empty($candRombel) && (str_contains($cleanRombel, $candRombel) || str_contains($candRombel, $cleanRombel))) {
                            $selected = $cand;
                            break;
                        }
                    }
                    if (! $selected) {
                        $selected = $candidates->first();
                    }
                }
            }

            if (! $selected) {
                continue;
            }

            $totalMatched++;

            $role = 'Anggota';
            if ($ekskulName === 'Pramuka') {
                $role = $pramukaRoles[self::cleanName($selected->name)] ?? 'Penegak';
            }

            foreach ($def['target_codes'] as $tCode) {
                $ekskul = $ekskulModelsByCode[$tCode];

                DB::table('extracurricular_student')->updateOrInsert(
                    [
                        'extracurricular_id' => $ekskul->id,
                        'student_id' => $selected->id,
                    ],
                    [
                        'role' => $role,
                        'joined_at' => now()->startOfYear(),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );

                if (! isset($summary[$ekskul->name])) {
                    $summary[$ekskul->name] = [
                        'total_input' => 0,
                        'matched' => 0,
                        'unmatched' => 0,
                    ];
                }
                $summary[$ekskul->name]['total_input']++;
                $summary[$ekskul->name]['matched']++;
            }
        }

        app(UserRoleSyncService::class)->syncAll();

        return [
            'success' => true,
            'total_input' => $totalInput,
            'total_matched' => $totalMatched,
            'summary' => $summary,
        ];
    }
}
