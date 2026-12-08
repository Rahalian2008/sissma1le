<?php

namespace App\Services;

use App\Models\AiSetting;
use App\Models\BkPsychologicalTestResult;
use App\Models\SchoolSetting;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class BkPsychologicalAiAnalysisService
{
    /** @var array<string, string> */
    private const RETIRED_GEMINI_ALIASES = [
        'gemini-1.5-flash' => 'gemini-flash-lite-latest',
        'gemini-1.5-pro' => 'gemini-3.5-flash',
        'gemini-1.5-flash-8b' => 'gemini-flash-lite-latest',
        'gemini-2.0-flash-exp' => 'gemini-flash-lite-latest',
    ];

    /**
     * Dapatkan API Key Gemini efektif dari AiSetting, SchoolSetting, config, atau environment.
     */
    public static function getGeminiApiKey(): ?string
    {
        try {
            if (Schema::hasTable('ai_settings')) {
                $aiSetting = AiSetting::first();
                if ($aiSetting) {
                    if (! $aiSetting->is_active) {
                        return null;
                    }
                    $effective = $aiSetting->getEffectiveApiKey();
                    if (! empty($effective)) {
                        return $effective;
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::debug('AiSetting lookup skipped in BkPsychologicalAiAnalysisService: '.$e->getMessage());
        }

        $key = trim((string) (SchoolSetting::get('gemini_api_key') ?: config('services.gemini.api_key', '')));
        if ($key === '') {
            $key = trim((string) env('GEMINI_API_KEY', ''));
        }

        return $key !== '' ? $key : null;
    }

    /**
     * Dapatkan model Gemini aktif yang telah dinormalisasi dari alias usang.
     */
    public static function getGeminiModel(): string
    {
        $rawModel = '';

        try {
            if (Schema::hasTable('ai_settings')) {
                $aiSetting = AiSetting::first();
                if ($aiSetting && ! empty($aiSetting->model)) {
                    $rawModel = trim((string) $aiSetting->model);
                }
            }
        } catch (\Throwable) {
            // Abaikan bila tabel belum termigrasi
        }

        if ($rawModel === '') {
            $rawModel = trim((string) (SchoolSetting::get('gemini_model') ?: config('services.gemini.model', 'gemini-flash-lite-latest')));
        }

        $normalized = strtolower($rawModel);

        return self::RETIRED_GEMINI_ALIASES[$normalized]
            ?? ($normalized !== '' ? $rawModel : 'gemini-flash-lite-latest');
    }

    /**
     * Jalankan analisis psikometrik berbasis bukti aktual (grounded) untuk 1 hasil tes psikotes.
     *
     * @return array<string, mixed>
     */
    public function analyzeTestResult(BkPsychologicalTestResult $result): array
    {
        $result->load(['test.questions', 'student.schoolClass']);
        $test = $result->test;
        $student = $result->student;

        $rawScores = $result->dimension_scores['raw'] ?? [];
        $percentages = $result->dimension_scores['percentages'] ?? [];
        $dominant = (string) ($result->dominant_dimension ?: '');
        $secondary = $result->secondary_dimension;
        $tertiary = $result->tertiary_dimension;
        $hollandCode = $result->holland_code;
        $itemAnalysis = $result->item_analysis ?: [];

        $pctValues = array_values($percentages);
        $domPct = (float) ($percentages[$dominant] ?? 0);
        $secPct = $secondary ? (float) ($percentages[$secondary] ?? 0) : 0.0;
        $scoreSpread = round($domPct - $secPct, 1);

        $empiricalProfile = $student
            ? $this->collectStudentEmpiricalProfile($student, (int) $result->id)
            : $this->emptyEmpiricalProfile();

        $context = [
            'student_name' => $student?->name ?? 'Peserta Didik',
            'student_nisn' => $student?->nisn ?? '-',
            'student_class' => $student?->schoolClass?->name ?? 'Belum Terpetakan',
            'student_grade_level' => $student?->getNormalizedGrade() ?? '-',
            'student_gender' => $student?->gender ?? '-',
            'test_slug' => $test?->slug ?? 'general',
            'test_name' => $test?->name ?? 'Asesmen Psikologis',
            'test_category' => $test?->category ?? 'UMUM',
            'test_desc' => $test?->short_desc ?? '',
            'total_questions' => (int) ($test?->questions?->count() ?? count($result->answers ?? [])),
            'answered_count' => (int) ($itemAnalysis['total_items_answered'] ?? count($result->answers ?? [])),
            'raw_scores' => $rawScores,
            'percentages' => $percentages,
            'dominant' => $dominant,
            'dominant_pct' => $domPct,
            'secondary' => $secondary,
            'secondary_pct' => $secPct,
            'tertiary' => $tertiary,
            'score_spread' => $scoreSpread,
            'is_balanced_profile' => count($pctValues) >= 2 && $scoreSpread <= 6.0,
            'holland_code' => $hollandCode,
            'top_items' => array_slice($itemAnalysis['top_strengths'] ?? [], 0, 8),
            'growth_items' => array_slice($itemAnalysis['growth_areas'] ?? [], 0, 6),
            'empirical' => $empiricalProfile,
        ];

        $apiKey = self::getGeminiApiKey();
        if (! empty($apiKey) && ! empty($percentages)) {
            $prompt = $this->buildTestResultPrompt($result, $context);
            $aiResponse = $this->callGemini($prompt, $this->buildSystemInstruction());

            if ($aiResponse && ! empty($aiResponse['data']) && is_array($aiResponse['data'])) {
                return [
                    'success' => true,
                    'provider' => 'Google Gemini AI Grounded ('.$aiResponse['model'].')',
                    'model' => $aiResponse['model'],
                    'is_online_ai' => true,
                    'report' => $this->groundAndSanitizeMasterReport($aiResponse['data'], $context),
                ];
            }
        }

        $fallbackReport = $this->generateDeterministicFallback($result, $context);

        return [
            'success' => true,
            'provider' => 'SIS-SMA1LE Grounded Psychometric Engine (Lokal)',
            'model' => 'grounded-popbk-v3',
            'is_online_ai' => false,
            'report' => $fallbackReport,
        ];
    }

    /**
     * Kumpulkan rekam jejak faktual peserta didik dari database dengan guard lengkap (zero fabrication).
     *
     * @return array<string, mixed>
     */
    protected function collectStudentEmpiricalProfile(Student $student, ?int $excludeResultId = null): array
    {
        $profile = $this->emptyEmpiricalProfile();

        // 1. Presensi Sekolah Aktual
        try {
            if (Schema::hasTable('attendances')) {
                $att = DB::table('attendances')
                    ->where('student_id', $student->id)
                    ->selectRaw("
                        COUNT(*) as total,
                        SUM(CASE WHEN UPPER(status) IN ('HADIR', 'TERLAMBAT') THEN 1 ELSE 0 END) as effective_present,
                        SUM(CASE WHEN UPPER(status) = 'HADIR' THEN 1 ELSE 0 END) as hadir,
                        SUM(CASE WHEN UPPER(status) = 'TERLAMBAT' THEN 1 ELSE 0 END) as terlambat,
                        SUM(CASE WHEN UPPER(status) = 'SAKIT' THEN 1 ELSE 0 END) as sakit,
                        SUM(CASE WHEN UPPER(status) = 'IZIN' THEN 1 ELSE 0 END) as izin,
                        SUM(CASE WHEN UPPER(status) = 'ALPA' THEN 1 ELSE 0 END) as alpa
                    ")
                    ->first();

                $total = (int) ($att->total ?? 0);
                $rate = $total > 0 ? round((((int) $att->effective_present) / $total) * 100, 1) : null;

                $profile['attendance'] = [
                    'has_records' => $total > 0,
                    'total' => $total,
                    'hadir' => (int) ($att->hadir ?? 0),
                    'terlambat' => (int) ($att->terlambat ?? 0),
                    'sakit' => (int) ($att->sakit ?? 0),
                    'izin' => (int) ($att->izin ?? 0),
                    'alpa' => (int) ($att->alpa ?? 0),
                    'rate' => $rate,
                ];
            }
        } catch (\Throwable) {
            // Biarkan default
        }

        // 2. Prestasi Terverifikasi Aktual
        try {
            if (Schema::hasTable('achievements')) {
                $achRows = DB::table('achievements')
                    ->where('student_id', $student->id)
                    ->where('status', 'DIVERIFIKASI')
                    ->orderByDesc('date')
                    ->limit(5)
                    ->get(['title', 'level', 'points', 'date']);

                $profile['achievements'] = [
                    'count' => DB::table('achievements')->where('student_id', $student->id)->where('status', 'DIVERIFIKASI')->count(),
                    'total_points' => (int) DB::table('achievements')->where('student_id', $student->id)->where('status', 'DIVERIFIKASI')->sum('points'),
                    'items' => $achRows->map(fn ($a): string => trim("{$a->title} ({$a->level}, {$a->points} poin)"))->values()->all(),
                ];
            }
        } catch (\Throwable) {
            // Biarkan default
        }

        // 3. Catatan Pelanggaran Tata Tertib Terverifikasi Aktual
        try {
            if (Schema::hasTable('violations')) {
                $violRows = DB::table('violations')
                    ->leftJoin('violation_categories', 'violations.category_id', '=', 'violation_categories.id')
                    ->where('violations.student_id', $student->id)
                    ->where('violations.status', 'DIVERIFIKASI')
                    ->orderByDesc('violations.date')
                    ->limit(5)
                    ->get(['violation_categories.name as category_name', 'violations.points', 'violations.description']);

                $profile['violations'] = [
                    'count' => DB::table('violations')->where('student_id', $student->id)->where('status', 'DIVERIFIKASI')->count(),
                    'total_points' => (int) DB::table('violations')->where('student_id', $student->id)->where('status', 'DIVERIFIKASI')->sum('points'),
                    'items' => $violRows->map(fn ($v): string => trim(($v->category_name ?: 'Catatan Tata Tertib')." ({$v->points} poin)"))->values()->all(),
                ];
            }
        } catch (\Throwable) {
            // Biarkan default
        }

        // 4. Nilai Akademik / Rapor Kurikulum Nasional Aktual
        try {
            if (Schema::hasTable('kurnas_course_scores') && Schema::hasTable('course_classes') && Schema::hasTable('subjects')) {
                $scoreRows = DB::table('kurnas_course_scores')
                    ->join('course_classes', 'kurnas_course_scores.course_class_id', '=', 'course_classes.id')
                    ->join('subjects', 'course_classes.subject_id', '=', 'subjects.id')
                    ->where('kurnas_course_scores.student_id', $student->id)
                    ->whereNotNull('kurnas_course_scores.score')
                    ->select('subjects.name as subject_name', DB::raw('AVG(kurnas_course_scores.score) as avg_score'))
                    ->groupBy('subjects.id', 'subjects.name')
                    ->orderByDesc('avg_score')
                    ->get();

                if ($scoreRows->isNotEmpty()) {
                    $allAvg = round((float) $scoreRows->avg('avg_score'), 1);
                    $topSubjects = $scoreRows->take(5)->map(fn ($r): array => [
                        'subject' => (string) $r->subject_name,
                        'score' => round((float) $r->avg_score, 1),
                    ])->values()->all();
                    $growthSubjects = $scoreRows->reverse()->take(3)->map(fn ($r): array => [
                        'subject' => (string) $r->subject_name,
                        'score' => round((float) $r->avg_score, 1),
                    ])->values()->all();

                    $profile['academic'] = [
                        'has_scores' => true,
                        'subject_count' => $scoreRows->count(),
                        'overall_average' => $allAvg,
                        'top_subjects' => $topSubjects,
                        'growth_subjects' => $growthSubjects,
                    ];
                }
            }
        } catch (\Throwable) {
            // Biarkan default
        }

        // 5. Keikutsertaan Ekstrakurikuler Aktual
        try {
            if (Schema::hasTable('extracurricular_student') && Schema::hasTable('extracurriculars')) {
                $ekskul = DB::table('extracurricular_student')
                    ->join('extracurriculars', 'extracurricular_student.extracurricular_id', '=', 'extracurriculars.id')
                    ->where('extracurricular_student.student_id', $student->id)
                    ->pluck('extracurriculars.name')
                    ->filter()
                    ->values()
                    ->all();

                $profile['extracurriculars'] = $ekskul;
            }
        } catch (\Throwable) {
            // Biarkan default
        }

        // 6. Hasil Tes Psikotes Lain yang Sudah Dikerjakan Siswa
        try {
            if (Schema::hasTable('bk_psychological_test_results')) {
                $othersQuery = BkPsychologicalTestResult::with('test')
                    ->where('student_id', $student->id)
                    ->latest('taken_at');

                if ($excludeResultId !== null) {
                    $othersQuery->where('id', '!=', $excludeResultId);
                }

                $otherTests = [];
                foreach ($othersQuery->get() as $other) {
                    $slug = $other->test?->slug ?? 'lainnya';
                    if (isset($otherTests[$slug])) {
                        continue;
                    }
                    $otherDom = (string) ($other->dominant_dimension ?? '');
                    $otherPct = (float) (($other->dimension_scores['percentages'] ?? [])[$otherDom] ?? 0);
                    $otherTests[$slug] = [
                        'slug' => $slug,
                        'name' => $other->test?->name ?? strtoupper($slug),
                        'dominant' => $otherDom,
                        'dominant_pct' => $otherPct,
                        'holland_code' => $other->holland_code,
                        'profile_label' => $other->profile_label,
                    ];
                }
                $profile['other_tests'] = array_values($otherTests);
            }
        } catch (\Throwable) {
            // Biarkan default
        }

        return $profile;
    }

    /**
     * @return array<string, mixed>
     */
    protected function emptyEmpiricalProfile(): array
    {
        return [
            'attendance' => [
                'has_records' => false,
                'total' => 0,
                'hadir' => 0,
                'terlambat' => 0,
                'sakit' => 0,
                'izin' => 0,
                'alpa' => 0,
                'rate' => null,
            ],
            'achievements' => ['count' => 0, 'total_points' => 0, 'items' => []],
            'violations' => ['count' => 0, 'total_points' => 0, 'items' => []],
            'academic' => [
                'has_scores' => false,
                'subject_count' => 0,
                'overall_average' => null,
                'top_subjects' => [],
                'growth_subjects' => [],
            ],
            'extracurriculars' => [],
            'other_tests' => [],
        ];
    }

    /**
     * System instruction baku dengan pagar anti-halusinasi dan konteks pendidikan Indonesia aktual.
     */
    protected function buildSystemInstruction(): string
    {
        return <<<'SYS'
Anda adalah Konselor Pendidikan Senior & Psikometris BK SMA Negeri 1 Lengkong berbasis Panduan Operasional Penyelenggaraan Bimbingan dan Konseling (POP-BK), SKKPD ABKIN, serta Kurikulum Nasional Kemendikdasmen (Fase E Kelas X / Fase F Mapel Pilihan Kelas XI-XII) dan jalur seleksi PTN aktual (SNBP berbasis mapel pendukung, SNBT-UTBK, TKA, dan Vokasi).

PRINSIP MUTLAK AKURASI & ANTI-HALUSINASI (WAJIB DIPATUHI 100%):
1. DILARANG KERAS MENGARANG DATA. Gunakan HANYA data empiris, skor mentah, persentase, pernyataan butir tes, nilai akademik, presensi, ekstrakurikuler, prestasi, dan catatan yang tertulis eksplisit di dalam prompt.
2. Jika data pendukung (misal: nilai rapor, prestasi, pelanggaran, ekstrakurikuler, atau presensi) tercantum sebagai "BELUM_TERCATAT" atau "KOSONG", nyatakan apa adanya bahwa data tersebut belum tercatat dan anjurkan konfirmasi saat sesi konseling — JANGAN pernah mengarang nilai rapor, juara lomba, jabatan organisasi, atau nama aktivitas fiktif.
3. JANGAN mengubah atau menghitung ulang skor dimensi yang diberikan. Pertahankan persis persentase dan skor mentah sesuai input.
4. DILARANG mengarang skor IQ, tes klinis, atau memberi label gangguan kejiwaan/diagnosis patologis.
5. Setiap pernyataan analisis pada ringkasan, kekuatan, dan area pengembangan harus menautkan bukti nyata dari dimensi, persentase, serta pernyataan butir instrumen yang benar-benar dijawab siswa.
6. Bahasa Indonesia baku, objektif, empatik, tajam secara pedagogis, serta langsung dapat ditindaklanjuti oleh siswa, Guru BK, Wali Kelas, Guru Mapel, dan Orang Tua.
7. Kembalikan HANYA JSON murni yang valid sesuai skema tanpa markdown tambahan di luar JSON.
SYS;
    }

    /**
     * Susun Prompt empiris lengkap untuk Google Gemini AI (Single Test).
     *
     * @param  array<string, mixed>  $ctx
     */
    protected function buildTestResultPrompt(BkPsychologicalTestResult $result, array $ctx): string
    {
        $rawScoresJson = json_encode($ctx['raw_scores'], JSON_UNESCAPED_UNICODE);
        $pctJson = json_encode($ctx['percentages'], JSON_UNESCAPED_UNICODE);
        $empiricalJson = json_encode($ctx['empirical'], JSON_UNESCAPED_UNICODE);
        $takenAt = $result->taken_at ? $result->taken_at->format('Y-m-d H:i') : date('Y-m-d');

        $topItemsText = ! empty($ctx['top_items'])
            ? collect($ctx['top_items'])->map(fn (array $i): string => "- [{$i['dimension']}] \"{$i['statement']}\" (Skor {$i['score']}/4)")->implode("\n")
            : '- Belum ada butir jawaban berperingkat tinggi.';

        $growthItemsText = ! empty($ctx['growth_items'])
            ? collect($ctx['growth_items'])->map(fn (array $i): string => "- [{$i['dimension']}] \"{$i['statement']}\" (Skor {$i['score']}/4)")->implode("\n")
            : '- Belum ada butir area pertumbuhan tercatat.';

        $balanceNote = $ctx['is_balanced_profile']
            ? "YA (Selisih skor tertinggi dan kedua hanya {$ctx['score_spread']}%, sehingga profil cenderung multimodal/seimbang)."
            : "TIDAK (Selisih skor tertinggi dan kedua {$ctx['score_spread']}%, menandakan dominansi relatif tegas).";

        return <<<PROMPT
# EVALUASI HASIL TES PSIKOTES SISWA (GROUNDED EMPIRICAL PROMPT)

## A. IDENTITAS & KONTEKS AKTUAL SISWA
- Nama Siswa: {$ctx['student_name']}
- NISN: {$ctx['student_nisn']}
- Kelas / Tingkat: {$ctx['student_class']} (Fase/Tingkat: {$ctx['student_grade_level']})
- Jenis Kelamin: {$ctx['student_gender']}
- Tanggal Asesmen: {$takenAt} WIB
- Instrumen: {$ctx['test_name']} ({$ctx['test_slug']}) | Kategori: {$ctx['test_category']}
- Jumlah Butir Dijawab: {$ctx['answered_count']} dari {$ctx['total_questions']} butir

## B. DATA KUANTITATIF PSIKOMETRIK ASLI (DILARANG DIUBAH)
- Dimensi Dominan: {$ctx['dominant']} ({$ctx['dominant_pct']}%)
- Dimensi Sekunder: {$ctx['secondary']} ({$ctx['secondary_pct']}%)
- Dimensi Tersier: {$ctx['tertiary']}
- Kode Holland (jika RIASEC): {$ctx['holland_code']}
- Keseimbangan Skor Dominan-Sekunder: {$balanceNote}
- Skor Mentah Dimensi: {$rawScoresJson}
- Persentase Dimensi (%): {$pctJson}

## C. PERNYATAAN BUTIR TES DENGAN RESPONS TERTINGGI SISWA (BUKTI EMPIRIS KEKUATAN)
{$topItemsText}

## D. PERNYATAAN BUTIR TES DENGAN RESPONS TERENDAH SISWA (BUKTI EMPIRIS AREA PENGEMBANGAN)
{$growthItemsText}

## E. DATA SEKOLAH AKTUAL SISWA DARI DATABASE SIS-SMA1LE (JIKA KOSONG/FALSE, JANGAN DIKARANG!)
{$empiricalJson}

## F. FORMAT KELUARAN WAJIB (STRICT JSON OBJECT)
{
  "ringkasan_eksekutif": "2 paragraf ringkas berbasis angka persentase nyata, pernyataan butir dominan, dan kondisi aktual siswa (sebutkan jika profil seimbang/multimodal dan kaitkan dengan data akademik/presensi bila tersedia).",
  "hasil_penilaian_keseluruhan": [
    {
      "dimensi": "KODE_DIMENSI_ASLI",
      "nama_dimensi": "Nama Lengkap Dimensi",
      "skor": 0,
      "persentase": 0.0,
      "kategori": "Sangat Tinggi / Tinggi / Sedang / Perlu Stimulasi",
      "interpretasi": "Interpretasi faktual spesifik untuk siswa ini berdasarkan butir yang dijawab."
    }
  ],
  "analisis_mendalam": {
    "gambaran_umum": "Analisis interaksi antara dimensi dominan, sekunder, dan tersier secara akurat.",
    "dinamika_dominansi": "Penjelasan dinamika skor {$ctx['dominant']} ({$ctx['dominant_pct']}%) dibanding dimensi lainnya dan rujukan butir respons nyata.",
    "area_distraksi_atau_pertumbuhan": "Area yang skornya lebih rendah beserta strategi penanganannya."
  },
  "profil_potensi": {
    "potensi_intelektual": "Berdasarkan pola jawaban tes dan data belajar (tanpa mengarang IQ)",
    "potensi_bakat": "Bakat yang terindikasi langsung dari skor dimensi tertinggi",
    "potensi_akademik": "Rekomendasi gaya belajar & kaitannya dengan nilai mapel aktual bila tersedia",
    "potensi_sosial": "Kecenderungan interaksi sosial terindikasi",
    "potensi_kepemimpinan": "Potensi kepemimpinan berdasar profil",
    "potensi_kreativitas": "Daya inovasi/ekspresi berdasar dimensi",
    "pengembangan_karier": "Arah orientasi karier aktual sesuai kode profil"
  },
  "kekuatan_dan_area_pengembangan": {
    "kekuatan_utama": ["Kutip bukti nyata butir/dimensi 1", "Kutip bukti nyata 2", "Kutip bukti nyata 3"],
    "kekuatan_pendukung": ["Kekuatan sekunder 1", "Kekuatan sekunder 2"],
    "area_pengembangan": ["Area perbaikan berbasis skor rendah 1", "Area perbaikan 2"],
    "potensi_eksplorasi": ["Langkah eksplorasi realistis di SMA Negeri 1 Lengkong 1", "Langkah eksplorasi 2"],
    "hal_perlu_observasi": ["Poin verifikasi bagi Guru BK dalam sesi konseling tatap muka"]
  },
  "rekomendasi_pendidikan": {
    "mata_pelajaran_relevan": ["Mapel Pendukung SNBP / Fase F 1", "Mapel 2", "Mapel 3"],
    "bidang_studi_potensial": ["Rumpun Bidang 1", "Rumpun Bidang 2"],
    "ekstrakurikuler_relevan": ["Ekskul realistis 1", "Ekskul realistis 2"],
    "strategi_belajar_efektif": "Strategi belajar konkret sesuai modalitas siswa",
    "program_kompetensi": "Program penguatan kompetensi realistis untuk siswa SMA"
  },
  "rekomendasi_perguruan_tinggi_dan_karir": {
    "alternatif_bidang": ["Bidang A", "Bidang B", "Bidang C"],
    "program_studi": [
      {"jurusan": "Program Studi PTN/PTS 1", "fakultas": "Rumpun/Fakultas 1", "alasan": "Kesesuaian spesifik dengan profil {$ctx['dominant']} & data aktual siswa"},
      {"jurusan": "Program Studi PTN/PTS 2", "fakultas": "Rumpun/Fakultas 2", "alasan": "Kesesuaian spesifik"},
      {"jurusan": "Program Studi PTN/PTS 3", "fakultas": "Rumpun/Fakultas 3", "alasan": "Kesesuaian spesifik"}
    ],
    "profesi_rekomendasi": [
      {"profesi": "Profesi 1", "deskripsi": "Peran kerja nyata masa kini"},
      {"profesi": "Profesi 2", "deskripsi": "Peran kerja nyata masa kini"},
      {"profesi": "Profesi 3", "deskripsi": "Peran kerja nyata masa kini"}
    ],
    "kompetensi_kunci_disiapkan": ["Kompetensi 1", "Kompetensi 2", "Kompetensi 3"],
    "opsi_alternatif": "Opsi jalur SNBT/Vokasi/Sertifikasi sesuai kondisi siswa"
  },
  "rekomendasi_pengembangan_diri": {
    "karakter": "Pengembangan karakter & kedisiplinan relevan",
    "bakat_dan_minat": "Langkah pengembangan bakat nyata",
    "keterampilan_sosial": "Pengembangan keterampilan komunikasi & kolaborasi",
    "kepercayaan_diri": "Strategi penguatan efikasi diri"
  },
  "rencana_tindak_lanjut": {
    "jangka_pendek_1_bulan": [
      {"target": "Target 1 bln", "aktivitas": "Aktivitas konkret BK", "pic": "Guru BK & Siswa", "indikator": "Indikator terukur", "evaluasi": "Cara cek"}
    ],
    "jangka_menengah_3_bulan": [
      {"target": "Target 3 bln", "aktivitas": "Aktivitas pendampingan akademik/eksplorasi karier", "pic": "Wali Kelas & Guru BK", "indikator": "Indikator terukur", "evaluasi": "Cara cek"}
    ],
    "jangka_panjang_6_bulan": [
      {"target": "Target 6 bln", "aktivitas": "Evaluasi kesiapan Fase F / SNBP-SNBT", "pic": "Sekolah & Orang Tua", "indikator": "Indikator terukur", "evaluasi": "Cara cek"}
    ]
  },
  "rekomendasi_pihak_sekolah": {
    "guru_bk": "Tindakan konseling konkret berbasis data tes & validasi data sekolah",
    "wali_kelas": "Pendampingan harian kelas yang tepat",
    "guru_mata_pelajaran": "Diferensiasi pembelajaran relevan",
    "orang_tua": "Panduan dukungan orang tua yang hangat & realistis",
    "kesiswaan": "Pembinaan kegiatan kesiswaan/ekskul yang cocok",
    "kepala_sekolah": "Dukungan kebijakan layanan pembinaan bakat"
  },
  "kesimpulan_akhir": {
    "gambaran_umum": "Intisari faktual profil siswa tanpa klaim berlebihan",
    "kekuatan_paling_menonjol": "Kekuatan utama sesuai dimensi dominan & butir skor tertinggi",
    "area_pengembangan_utama": "Area prioritas pembinaan sesuai skor rendah",
    "tindak_lanjut_prioritas": "Langkah paling mendesak bagi siswa dan Guru BK"
  },
  "prioritas_keputusan": {
    "level": "PRIORITAS_1 / PRIORITAS_2 / PRIORITAS_3",
    "label": "PENGEMBANGAN POTENSI / PENGUATAN KEMAMPUAN / KONSELING DAN EKSPLORASI",
    "deskripsi": "Penjelasan objektif prioritas intervensi",
    "alasan": "Alasan berbasis persentase dan keseimbangan skor nyata"
  }
}
PROMPT;
    }

    /**
     * Panggil Google Gemini API dengan cascade model aktif terbaru, temperature rendah (0.15), & budget waktu ketat.
     *
     * @return array<string, mixed>|null
     */
    protected function callGemini(string $prompt, ?string $systemInstruction = null): ?array
    {
        $apiKey = self::getGeminiApiKey();
        if (empty($apiKey)) {
            return null;
        }

        $configuredModel = self::getGeminiModel();
        $modelsToTry = array_values(array_unique(array_filter([
            $configuredModel,
            'gemini-flash-lite-latest',
            'gemini-3.1-flash-lite',
            'gemini-flash-latest',
            'gemini-3.5-flash',
        ])));

        $budgetStart = microtime(true);
        $maxBudgetSeconds = 15.0;

        foreach ($modelsToTry as $index => $targetModel) {
            $elapsed = microtime(true) - $budgetStart;
            if ($index > 0 && $elapsed >= $maxBudgetSeconds) {
                break;
            }

            $attemptTimeout = $index === 0
                ? 7
                : max(4, min(7, (int) ceil($maxBudgetSeconds - $elapsed)));

            try {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$targetModel}:generateContent?key={$apiKey}";

                $payload = [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [['text' => $prompt]],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.15,
                        'topP' => 0.85,
                        'maxOutputTokens' => 4096,
                        'responseMimeType' => 'application/json',
                    ],
                ];

                if (! empty($systemInstruction)) {
                    $payload['systemInstruction'] = [
                        'parts' => [['text' => $systemInstruction]],
                    ];
                }

                $response = Http::connectTimeout(4)
                    ->timeout($attemptTimeout)
                    ->withoutVerifying()
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->post($url, $payload);

                if ($response->successful()) {
                    $rawText = (string) $response->json('candidates.0.content.parts.0.text', '');

                    if ($rawText !== '') {
                        $parsed = $this->extractJsonFromText($rawText);

                        if (is_array($parsed) && (isset($parsed['ringkasan_eksekutif']) || isset($parsed['prioritas_keputusan']))) {
                            return [
                                'model' => $targetModel,
                                'data' => $parsed,
                            ];
                        }
                    }
                } else {
                    Log::warning("Gemini API psikotes call failed on [{$targetModel}]: HTTP {$response->status()}", [
                        'body' => substr($response->body(), 0, 200),
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning("Gemini API psikotes exception on [{$targetModel}]: ".$e->getMessage());
            }
        }

        return null;
    }

    /**
     * Ekstrak JSON valid dari teks respons LLM.
     *
     * @return array<string, mixed>|null
     */
    protected function extractJsonFromText(string $rawText): ?array
    {
        $cleanJson = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($rawText));
        $parsed = json_decode((string) $cleanJson, true);
        if (is_array($parsed)) {
            return $parsed;
        }

        if (preg_match('/\{.*\}/s', (string) $cleanJson, $matches)) {
            $parsedInner = json_decode($matches[0], true);
            if (is_array($parsedInner)) {
                return $parsedInner;
            }
        }

        return null;
    }

    /**
     * Grounding lock: pastikan seluruh angka psikometri, daftar dimensi, dan prioritas
     * terkunci persis sesuai data matematis dari database (tidak dapat diubah oleh halusinasi AI).
     *
     * @param  array<string, mixed>  $raw
     * @param  array<string, mixed>  $ctx
     * @return array<string, mixed>
     */
    protected function groundAndSanitizeMasterReport(array $raw, array $ctx): array
    {
        $defaults = $this->generateDeterministicFallbackFromContext($ctx);

        $rawEvaluations = [];
        if (! empty($raw['hasil_penilaian_keseluruhan']) && is_array($raw['hasil_penilaian_keseluruhan'])) {
            foreach ($raw['hasil_penilaian_keseluruhan'] as $row) {
                if (is_array($row) && ! empty($row['dimensi'])) {
                    $rawEvaluations[strtoupper(trim((string) $row['dimensi']))] = $row;
                }
            }
        }

        $groundedOverall = [];
        foreach ($defaults['hasil_penilaian_keseluruhan'] as $baseRow) {
            $dimKey = strtoupper(trim((string) $baseRow['dimensi']));
            $aiRow = $rawEvaluations[$dimKey] ?? null;
            $interp = is_array($aiRow) ? trim((string) ($aiRow['interpretasi'] ?? '')) : '';

            $groundedOverall[] = [
                'dimensi' => $baseRow['dimensi'],
                'nama_dimensi' => $baseRow['nama_dimensi'],
                'skor' => $baseRow['skor'],
                'persentase' => $baseRow['persentase'],
                'kategori' => $baseRow['kategori'],
                'interpretasi' => $interp !== '' ? $interp : $baseRow['interpretasi'],
            ];
        }

        $kesimpulanRaw = $raw['kesimpulan_akhir'] ?? null;
        if (is_array($defaults['kesimpulan_akhir'])) {
            if (is_array($kesimpulanRaw)) {
                $kesimpulan = array_merge($defaults['kesimpulan_akhir'], array_filter($kesimpulanRaw, fn ($v): bool => ! empty($v)));
            } elseif (is_string($kesimpulanRaw) && trim($kesimpulanRaw) !== '') {
                $kesimpulan = array_merge($defaults['kesimpulan_akhir'], ['gambaran_umum' => trim($kesimpulanRaw)]);
            } else {
                $kesimpulan = $defaults['kesimpulan_akhir'];
            }
        } else {
            $kesimpulan = is_string($kesimpulanRaw) && trim($kesimpulanRaw) !== ''
                ? trim($kesimpulanRaw)
                : $defaults['kesimpulan_akhir'];
        }

        $aiPriority = is_array($raw['prioritas_keputusan'] ?? null) ? $raw['prioritas_keputusan'] : [];
        $groundedPriority = array_merge($defaults['prioritas_keputusan'], [
            'deskripsi' => ! empty($aiPriority['deskripsi']) ? (string) $aiPriority['deskripsi'] : $defaults['prioritas_keputusan']['deskripsi'],
            'alasan' => ! empty($aiPriority['alasan']) ? (string) $aiPriority['alasan'] : $defaults['prioritas_keputusan']['alasan'],
        ]);

        return [
            'ringkasan_eksekutif' => ! empty($raw['ringkasan_eksekutif']) && is_string($raw['ringkasan_eksekutif'])
                ? trim($raw['ringkasan_eksekutif'])
                : $defaults['ringkasan_eksekutif'],
            'hasil_penilaian_keseluruhan' => ! empty($groundedOverall) ? $groundedOverall : $defaults['hasil_penilaian_keseluruhan'],
            'analisis_mendalam' => $this->mergeGroundedArray($defaults['analisis_mendalam'], $raw['analisis_mendalam'] ?? []),
            'profil_potensi' => $this->mergeGroundedArray($defaults['profil_potensi'], $raw['profil_potensi'] ?? []),
            'kekuatan_dan_area_pengembangan' => $this->mergeGroundedArray($defaults['kekuatan_dan_area_pengembangan'], $raw['kekuatan_dan_area_pengembangan'] ?? []),
            'rekomendasi_pendidikan' => $this->mergeGroundedArray($defaults['rekomendasi_pendidikan'], $raw['rekomendasi_pendidikan'] ?? []),
            'rekomendasi_perguruan_tinggi_dan_karir' => $this->mergeGroundedArray($defaults['rekomendasi_perguruan_tinggi_dan_karir'], $raw['rekomendasi_perguruan_tinggi_dan_karir'] ?? []),
            'rekomendasi_pengembangan_diri' => $this->mergeGroundedArray($defaults['rekomendasi_pengembangan_diri'], $raw['rekomendasi_pengembangan_diri'] ?? []),
            'rencana_tindak_lanjut' => $this->mergeGroundedArray($defaults['rencana_tindak_lanjut'], $raw['rencana_tindak_lanjut'] ?? []),
            'rekomendasi_pihak_sekolah' => $this->mergeGroundedArray($defaults['rekomendasi_pihak_sekolah'], $raw['rekomendasi_pihak_sekolah'] ?? []),
            'kesimpulan_akhir' => $kesimpulan,
            'prioritas_keputusan' => $groundedPriority,
        ];
    }

    /**
     * Gabungkan array AI dengan baseline tanpa menimpa field default dengan nilai kosong.
     *
     * @param  array<string, mixed>  $base
     * @return array<string, mixed>
     */
    protected function mergeGroundedArray(array $base, mixed $incoming): array
    {
        if (! is_array($incoming)) {
            return $base;
        }

        foreach ($base as $key => $defaultValue) {
            if (! array_key_exists($key, $incoming)) {
                continue;
            }
            $candidate = $incoming[$key];
            if (is_array($defaultValue) && is_array($candidate) && ! empty($candidate)) {
                $base[$key] = $candidate;
            } elseif (! is_array($defaultValue) && is_string($candidate) && trim($candidate) !== '') {
                $base[$key] = trim($candidate);
            }
        }

        return $base;
    }

    /**
     * Fallback Heuristik Berbasis Bukti Aktual (100% dimension-aware, item-grounded, anti-mengarang).
     *
     * @param  array<string, mixed>  $ctx
     * @return array<string, mixed>
     */
    protected function generateDeterministicFallback(BkPsychologicalTestResult $result, array $ctx): array
    {
        return $this->generateDeterministicFallbackFromContext($ctx);
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @return array<string, mixed>
     */
    protected function generateDeterministicFallbackFromContext(array $ctx): array
    {
        $testSlug = (string) ($ctx['test_slug'] ?? 'general');
        $dominant = (string) ($ctx['dominant'] ?? '');
        $secondary = $ctx['secondary'] ?? null;
        $studentName = (string) ($ctx['student_name'] ?? 'Peserta Didik');
        $studentClass = (string) ($ctx['student_class'] ?? '-');
        $percentages = $ctx['percentages'] ?? [];
        $rawScores = $ctx['raw_scores'] ?? [];
        $empirical = $ctx['empirical'] ?? $this->emptyEmpiricalProfile();

        $hasScores = ! empty($percentages) && $dominant !== '';
        $domPct = $hasScores ? (float) ($percentages[$dominant] ?? 0) : 0.0;
        $secPct = ($hasScores && $secondary) ? (float) ($percentages[$secondary] ?? 0) : 0.0;
        $scoreSpread = round($domPct - $secPct, 1);

        $domMeta = $this->getDimensionKnowledge($testSlug, $dominant);
        $secMeta = $secondary ? $this->getDimensionKnowledge($testSlug, (string) $secondary) : null;

        $domName = $domMeta['label'];
        $secName = $secMeta ? $secMeta['label'] : 'Dimensi Pendukung Seimbang';

        $priority = $this->computePriorityDecision($studentName, $domName, $domPct, $secName, $secPct, $scoreSpread, $hasScores);

        // Ekstrak butir nyata respons siswa (tanpa mengarang)
        $topItems = $ctx['top_items'] ?? [];
        $growthItems = $ctx['growth_items'] ?? [];
        $strengthBulletItems = [];
        foreach (array_slice($topItems, 0, 3) as $item) {
            $stmt = trim((string) ($item['statement'] ?? ''));
            $sc = (int) ($item['score'] ?? 0);
            $dim = (string) ($item['dimension'] ?? $dominant);
            if ($stmt !== '' && $sc > 0) {
                $strengthBulletItems[] = "[{$dim} • Skor {$sc}/4] \"{$stmt}\"";
            }
        }
        if (empty($strengthBulletItems)) {
            $strengthBulletItems = $domMeta['strengths'];
        }

        $growthBulletItems = [];
        foreach (array_slice($growthItems, 0, 2) as $item) {
            $stmt = trim((string) ($item['statement'] ?? ''));
            $sc = (int) ($item['score'] ?? 0);
            $dim = (string) ($item['dimension'] ?? '');
            if ($stmt !== '' && $sc > 0) {
                $growthBulletItems[] = "Penguatan aspek [{$dim} • Skor {$sc}/4]: \"{$stmt}\"";
            }
        }
        if (empty($growthBulletItems)) {
            $growthBulletItems = $domMeta['growth'];
        }

        // Susun fakta empiris sekolah nyata (hanya yang terisi di DB)
        $empiricalSummaryParts = [];
        $att = $empirical['attendance'] ?? [];
        if (! empty($att['has_records']) && $att['rate'] !== null) {
            $empiricalSummaryParts[] = "tingkat kehadiran tercatat {$att['rate']}% ({$att['hadir']} hadir dari {$att['total']} catatan presensi)";
        }
        $acad = $empirical['academic'] ?? [];
        if (! empty($acad['has_scores']) && ! empty($acad['top_subjects'])) {
            $topSubjText = collect($acad['top_subjects'])->take(3)->map(fn (array $s): string => "{$s['subject']} ({$s['score']})")->implode(', ');
            $empiricalSummaryParts[] = "capaian nilai akademik tercatat rata-rata {$acad['overall_average']} dengan nilai tertinggi pada {$topSubjText}";
        }
        $ekskul = $empirical['extracurriculars'] ?? [];
        if (! empty($ekskul)) {
            $empiricalSummaryParts[] = 'mengikuti ekstrakurikuler: '.implode(', ', array_slice($ekskul, 0, 3));
        }
        $ach = $empirical['achievements'] ?? [];
        if (! empty($ach['count'])) {
            $empiricalSummaryParts[] = "memiliki {$ach['count']} prestasi terverifikasi ({$ach['total_points']} poin)";
        }

        $empiricalSentence = ! empty($empiricalSummaryParts)
            ? ' Data faktual sekolah yang tercatat di SIS-SMA1LE menunjukkan '.implode('; ', $empiricalSummaryParts).'.'
            : ' Data pendukung tambahan (nilai rapor/ekstrakurikuler/presensi terakumulasi) dapat dikonfirmasi langsung pada sesi konseling BK karena belum seluruhnya terinput di basis data.';

        $testName = (string) ($ctx['test_name'] ?? 'Asesmen Psikologis & Peminatan Siswa');
        if (! $hasScores) {
            $summary = "Laporan asesmen psikologis {$studentName} ({$studentClass}) pada instrumen {$testName}. Saat ini butir jawaban dimensi belum tercatat lengkap sehingga profil dominan belum dapat disimpulkan secara matematis. Disarankan peserta didik menyelesaikan pengisian instrumen terlebih dahulu bersama Guru BK.";
        } else {
            $multimodalPhrase = ($secondary && $scoreSpread <= 6.0)
                ? " Dengan selisih tipis {$scoreSpread}% terhadap {$secName} ({$secPct}%), profil ananda bersifat kombinasi/multimodal {$domName}–{$secName}."
                : " Selisih terhadap dimensi sekunder {$secName} ({$secPct}%) sebesar {$scoreSpread}%, menandakan preferensi utama terarah pada {$domName}.";

            $summary = "Berdasarkan pengukuran instrumen {$testName} atas {$ctx['answered_count']} butir pernyataan yang dijawab oleh {$studentName} ({$studentClass}), profil tertinggi teridentifikasi pada dimensi {$domName} dengan capaian {$domPct}% ({$rawScores[$dominant]} poin).{$multimodalPhrase}{$empiricalSentence}";
        }

        // Susun hasil penilaian keseluruhan terurut persentase
        $overall = [];
        foreach ($percentages as $dim => $pct) {
            $meta = $this->getDimensionKnowledge($testSlug, (string) $dim);
            $cat = $this->classifyScoreCategory((float) $pct);
            $rawVal = (int) ($rawScores[$dim] ?? 0);
            $overall[] = [
                'dimensi' => $dim,
                'nama_dimensi' => $meta['label'],
                'skor' => $rawVal,
                'persentase' => (float) $pct,
                'kategori' => $cat,
                'interpretasi' => "Capaian {$pct}% ({$rawVal} poin — kategori {$cat}). {$meta['short_role']}",
            ];
        }

        $relevantSubjects = $domMeta['subjects'];
        if (! empty($acad['top_subjects'])) {
            $actualSubjNames = array_map(fn (array $s): string => $s['subject']." (Aktual: {$s['score']})", array_slice($acad['top_subjects'], 0, 2));
            $relevantSubjects = array_values(array_unique(array_merge($actualSubjNames, $relevantSubjects)));
        }

        $ekskulList = ! empty($ekskul) ? array_values(array_unique(array_merge($ekskul, $domMeta['ekskul']))) : $domMeta['ekskul'];

        return [
            'ringkasan_eksekutif' => $summary,
            'hasil_penilaian_keseluruhan' => $overall,
            'analisis_mendalam' => [
                'gambaran_umum' => $hasScores
                    ? "Profil {$studentName} bertumpu pada {$domName} ({$domPct}%). {$domMeta['summary_insight']}"
                    : 'Menunggu penyelesaian pengisian instrumen untuk pemetaan profil menyeluruh.',
                'dinamika_dominansi' => $hasScores && $secondary
                    ? "Dimensi {$domName} ({$domPct}%) menjadi pendorong utama pengambilan keputusan dan cara kerja siswa, sementara {$secName} ({$secPct}%) berperan sebagai modalitas pendukung."
                    : 'Analisis dinamika dominansi ditentukan oleh proporsi skor dimensi tertinggi dari butir instrumen yang telah dijawab.',
                'area_distraksi_atau_pertumbuhan' => ! empty($growthBulletItems)
                    ? implode('; ', $growthBulletItems).'. Strategi adaptasi: '.$domMeta['growth_strategy']
                    : $domMeta['growth_strategy'],
            ],
            'profil_potensi' => [
                'potensi_intelektual' => "Pola penalaran menonjol pada orientasi {$domName} tanpa mengklaim angka IQ numerik karena instrumen ini mengukur preferensi/kecerdasan non-IQ.",
                'potensi_bakat' => $domMeta['talent_focus'],
                'potensi_akademik' => $domMeta['academic_readiness'],
                'potensi_sosial' => $domMeta['social_style'],
                'potensi_kepemimpinan' => $domMeta['leadership_style'],
                'potensi_kreativitas' => $domMeta['creativity_style'],
                'pengembangan_karier' => 'Sangat selaras dengan klaster bidang: '.implode(', ', $domMeta['career_fields']).'.',
            ],
            'kekuatan_dan_area_pengembangan' => [
                'kekuatan_utama' => $strengthBulletItems,
                'kekuatan_pendukung' => $secMeta ? $secMeta['strengths'] : ['Keterbukaan terhadap pembimbingan akademik dan refleksi diri.'],
                'area_pengembangan' => $growthBulletItems,
                'potensi_eksplorasi' => [
                    'Aktif dalam kegiatan ekstrakurikuler relevan: '.implode(', ', array_slice($domMeta['ekskul'], 0, 2)).'.',
                    'Menyiapkan portofolio karya / capaian mapel pendukung SNBP sesuai Kurikulum Nasional Fase F.',
                ],
                'hal_perlu_observasi' => [
                    'Konfirmasi keselarasan hasil tes dengan nilai rapor dan aspirasi pribadi saat sesi konseling BK.',
                    'Pemantauan konsistensi kehadiran harian dan manajemen beban tugas sekolah.',
                ],
            ],
            'rekomendasi_pendidikan' => [
                'mata_pelajaran_relevan' => array_slice($relevantSubjects, 0, 4),
                'bidang_studi_potensial' => $domMeta['career_fields'],
                'ekstrakurikuler_relevan' => array_slice($ekskulList, 0, 3),
                'strategi_belajar_efektif' => $domMeta['study_strategy'],
                'program_kompetensi' => $domMeta['competency_program'],
            ],
            'rekomendasi_perguruan_tinggi_dan_karir' => [
                'alternatif_bidang' => $domMeta['career_fields'],
                'program_studi' => $domMeta['majors'],
                'profesi_rekomendasi' => $domMeta['professions'],
                'kompetensi_kunci_disiapkan' => $domMeta['key_skills'],
                'opsi_alternatif' => $domMeta['alternative_path'],
            ],
            'rekomendasi_pengembangan_diri' => [
                'karakter' => 'Menjaga kejujuran akademik, kedisiplinan waktu, dan tanggung jawab terhadap komitmen belajar.',
                'bakat_dan_minat' => $domMeta['talent_action'],
                'keterampilan_sosial' => 'Membangun komunikasi asertif dan kolaborasi sehat dalam kerja tim.',
                'kepercayaan_diri' => 'Mengenali kekuatan nyata pada dimensi '.$domName.' tanpa membandingkan diri secara tidak adil.',
            ],
            'rencana_tindak_lanjut' => [
                'jangka_pendek_1_bulan' => [
                    [
                        'target' => "Validasi Profil {$domName} & Konfirmasi Minat",
                        'aktivitas' => 'Sesi konseling individual bersama Guru BK untuk memverifikasi hasil skor nyata dengan kondisi belajar siswa.',
                        'pic' => 'Guru BK & Siswa',
                        'indikator' => 'Siswa memahami kekuatan dan area pengembangannya berdasarkan bukti butir tes.',
                        'evaluasi' => 'Catatan layanan konseling individual minggu ke-4.',
                    ],
                ],
                'jangka_menengah_3_bulan' => [
                    [
                        'target' => 'Penyelarasan Mapel Pilihan Fase F & Portofolio',
                        'aktivitas' => 'Menyelaraskan strategi belajar harian pada mapel pendukung serta mengikuti kegiatan pembinaan bakat relevan.',
                        'pic' => 'Wali Kelas & Guru BK',
                        'indikator' => 'Siswa menetapkan minimal 2-3 rencana jurusan SNBP/SNBT/Vokasi terukur.',
                        'evaluasi' => 'Pencatatan peminatan siswa pada rekap BK.',
                    ],
                ],
                'jangka_panjang_6_bulan' => [
                    [
                        'target' => 'Kesiapan Akademik & Kelanjutan Studi',
                        'aktivitas' => 'Evaluasi kemajuan nilai rapor semester berjalan dan penyiapan bukti portofolio prestasi bila dibutuhkan.',
                        'pic' => 'Wali Kelas, Guru BK & Orang Tua',
                        'indikator' => 'Kenaikan konsistensi capaian belajar pada mapel pendukung jurusan pilihan.',
                        'evaluasi' => 'Review rapor semester dan konsultasi tripartit bersama orang tua.',
                    ],
                ],
            ],
            'rekomendasi_pihak_sekolah' => [
                'guru_bk' => "Verifikasi hasil {$domName} ({$domPct}%) milik {$studentName} melalui wawancara konseling singkat dan lengkapi tes pelengkap (VAK/RIASEC/Gardner) jika belum selesai.",
                'wali_kelas' => 'Berikan umpan balik positif yang selaras dengan modalitas '.$domName.' serta pantau perkembangan kehadiran siswa.',
                'guru_mata_pelajaran' => 'Terapkan diferensiasi strategi dan produk tugas agar kekuatan '.$domName.' siswa dapat tersalurkan optimal.',
                'orang_tua' => 'Dampingi ananda dengan dialog terbuka mengenai pilihan studi lanjut di bidang '.implode(' / ', array_slice($domMeta['career_fields'], 0, 2)).' tanpa memberi tekanan sepihak.',
                'kesiswaan' => 'Arahkan penyaluran minat melalui pembinaan ekstrakurikuler '.implode(', ', array_slice($domMeta['ekskul'], 0, 2)).'.',
                'kepala_sekolah' => 'Mendukung kebijakan pembelajaran terdiferensiasi dan layanan konseling karier berbasis data faktual di SMA Negeri 1 Lengkong.',
            ],
            'kesimpulan_akhir' => [
                'gambaran_umum' => $hasScores
                    ? "{$studentName} menunjukkan kecenderungan tertinggi pada {$domName} ({$domPct}%) dengan dimensi pendukung {$secName} ({$secPct}%)."
                    : "Profil psikometrik {$studentName} menunggu kelengkapan data jawaban instrumen.",
                'kekuatan_paling_menonjol' => $strengthBulletItems[0] ?? $domName,
                'area_pengembangan_utama' => $growthBulletItems[0] ?? $domMeta['growth_strategy'],
                'tindak_lanjut_prioritas' => 'Konseling konfirmasi bersama Guru BK dan sinkronisasi dengan capaian nilai akademik aktual.',
            ],
            'prioritas_keputusan' => $priority,
        ];
    }

    /**
     * Tentukan klasifikasi prioritas secara deterministik dari skor aktual.
     *
     * @return array{level: string, label: string, deskripsi: string, alasan: string}
     */
    protected function computePriorityDecision(
        string $studentName,
        string $domName,
        float $domPct,
        string $secName,
        float $secPct,
        float $scoreSpread,
        bool $hasScores
    ): array {
        if (! $hasScores) {
            return [
                'level' => 'PRIORITAS_3',
                'label' => 'KONSELING DAN EKSPLORASI',
                'deskripsi' => "Data butir jawaban instrumen untuk {$studentName} belum lengkap. Perlu pengisian/validasi asesmen terlebih dahulu bersama Guru BK.",
                'alasan' => 'Belum tersedia skor dimensi empiris untuk menetapkan profil dominan.',
            ];
        }

        if ($domPct >= 80 && $scoreSpread >= 6.0) {
            return [
                'level' => 'PRIORITAS_1',
                'label' => 'PENGEMBANGAN POTENSI',
                'deskripsi' => "Peserta didik {$studentName} menunjukkan profil dominan yang tegas pada {$domName} ({$domPct}%, unggul {$scoreSpread}% atas {$secName}). Siap diarahkan pada program pengayaan, lomba, dan peminatan prodi selaras.",
                'alasan' => "Skor dominan berada pada rentang sangat tinggi ({$domPct}%) dengan selisih jelas dari dimensi kedua ({$secPct}%).",
            ];
        }

        if ($domPct >= 65) {
            return [
                'level' => 'PRIORITAS_2',
                'label' => 'PENGUATAN KEMAMPUAN',
                'deskripsi' => "Peserta didik {$studentName} memiliki potensi baik pada {$domName} ({$domPct}%) dengan pendamping {$secName} ({$secPct}%). Perlu penguatan terstruktur dan eksplorasi studi lanjut.",
                'alasan' => "Skor dominan {$domPct}% berada pada kategori Tinggi dengan jarak {$scoreSpread}% terhadap dimensi sekunder.",
            ];
        }

        return [
            'level' => 'PRIORITAS_3',
            'label' => 'KONSELING DAN EKSPLORASI',
            'deskripsi' => "Profil skor {$studentName} masih tersebar relatif merata (tertinggi {$domName} {$domPct}%). Sangat dianjurkan konseling individual Guru BK untuk menggali minat otentik.",
            'alasan' => "Skor tertinggi ({$domPct}%) belum menunjukkan pemusatan dominan yang tajam.",
        ];
    }

    protected function classifyScoreCategory(float $pct): string
    {
        return match (true) {
            $pct >= 80 => 'Sangat Tinggi',
            $pct >= 65 => 'Tinggi',
            $pct >= 50 => 'Sedang / Cukup',
            default => 'Perlu Stimulasi',
        };
    }

    /**
     * Peta Pengetahuan Psikometri & Karier Aktual Indonesia per Instrumen & Dimensi.
     *
     * @return array<string, mixed>
     */
    public function getDimensionKnowledge(string $testSlug, string $dimension): array
    {
        $normDim = strtoupper(str_replace(' ', '_', trim($dimension)));
        $slug = strtolower(trim($testSlug));

        $map = [
            // --- VAK ---
            'vak:VISUAL' => [
                'label' => 'Visual (Spatial-Visual Modality)',
                'short_role' => 'Menyerap materi paling efektif melalui bagan, diagram, infografis, dan visualisasi terstruktur.',
                'summary_insight' => 'Informasi lebih mudah dipahami dan diingat saat diorganisasikan secara visual (peta konsep, kode warna, gambar proses).',
                'talent_focus' => 'Kepekaan terhadap tata letak informasi, ilustrasi visual, dan representasi grafis konsep.',
                'academic_readiness' => 'Cepat memahami pelajaran bermuatan grafik, geometri, geografi, biologi struktur, maupun diagram alur.',
                'social_style' => 'Memperhatikan ekspresi wajah lawan bicara dan nyaman dengan instruksi tertulis yang jelas.',
                'leadership_style' => 'Pemimpin yang merencanakan pekerjaan melalui papan rencana visual dan timeline terstruktur.',
                'creativity_style' => 'Menghasilkan ringkasan visual menarik, presentasi multimedia, atau rancangan tata letak grafis.',
                'study_strategy' => 'Gunakan mind mapping berwarna, stabilo pengelompokan konsep, infografis alur materi, dan video simulasi pembelajaran.',
                'growth_strategy' => 'Latih pula pencatatan poin penting saat mendengarkan penjelasan lisan tanpa slide agar tetap fokus pada diskusi verbal.',
                'competency_program' => 'Workshop Desain Presentasi Visual & Mind Mapping Akademik.',
                'talent_action' => 'Mengembangkan catatan grafis, portofolio desain, atau infografis rangkuman pelajaran.',
                'subjects' => ['Seni Rupa & Desain', 'Informatika / TIK', 'Geografi', 'Matematika Geometri'],
                'ekskul' => ['Jurnalistik & Fotografi Sekolah', 'IT Club / Desain Grafis', 'Karya Ilmiah Remaja (KIR)'],
                'career_fields' => ['Desain Komunikasi & Media Visual', 'Arsitektur & Tata Ruang', 'Teknologi Informasi & Produk Digital'],
                'majors' => [
                    ['jurusan' => 'Desain Komunikasi Visual (DKV) / Desain Media', 'fakultas' => 'Seni Rupa & Desain', 'alasan' => 'Mengoptimalkan kekuatan persepsi visual dan tata letak pesan.'],
                    ['jurusan' => 'Arsitektur / Perencanaan Wilayah dan Kota', 'fakultas' => 'Teknik & Perencanaan', 'alasan' => 'Memanfaatkan imajinasi spasial dalam merancang struktur ruang fungsional.'],
                    ['jurusan' => 'Sistem Informasi (Fokus UI/UX & Analisis Data)', 'fakultas' => 'Ilmu Komputer', 'alasan' => 'Memadukan representasi antarmuka visual dengan pemecahan masalah sistem.'],
                ],
                'professions' => [
                    ['profesi' => 'UI/UX Designer & Product Designer', 'deskripsi' => 'Merancang antarmuka aplikasi web dan mobile yang intuitif secara visual.'],
                    ['profesi' => 'Arsitek / Drafter Teknis', 'deskripsi' => 'Mengembangkan rancangan bangunan, tata ruang, dan visualisasi 3D.'],
                    ['profesi' => 'Visual Data Analyst', 'deskripsi' => 'Mengolah data menjadi dasbor dan grafik analitis untuk pengambilan keputusan.'],
                ],
                'key_skills' => ['Literasi Visual-Digital', 'Pemetaan Konsep (Mind Mapping)', 'Berpikir Analitis Terstruktur'],
                'alternative_path' => 'Vokasi multimedia terapan, animasi digital, atau sertifikasi desain grafis industri.',
                'strengths' => ['Cepat memahami bagan, diagram, peta konsep, dan materi visual.', 'Rapi dalam menyusun catatan terstruktur.', 'Peka terhadap detail pola visual.'],
                'growth' => ['Berlatih menyimak instruksi lisan panjang tanpa alat bantu visual.', 'Melatih artikulasi presentasi verbal di kelas.'],
            ],
            'vak:AUDITORI' => [
                'label' => 'Auditori (Auditory-Verbal Modality)',
                'short_role' => 'Menyerap materi paling efektif melalui penjelasan lisan, diskusi tanya-jawab, dan dialog interaktif.',
                'summary_insight' => 'Otak memproses makna secara tajam melalui ritme bahasa lisan, artikulasi penjelasan guru, dan bertukar gagasan verbal.',
                'talent_focus' => 'Kepekaan mendengar, berkomunikasi lisan, berargumentasi, dan menangkap intonasi gagasan.',
                'academic_readiness' => 'Unggul pada mata pelajaran diskusi, debat, bahasa, hukum, presentasi studi kasus, dan ceramah interaktif.',
                'social_style' => 'Aktif membangun dialog, cepat akrab lewat percakapan, dan responsif terhadap pertanyaan kelompok.',
                'leadership_style' => 'Kepemimpinan komunikatif yang menggerakkan rekan melalui pengarahan lisan dan persuasi.',
                'creativity_style' => 'Ekspresi ide lewat bercerita, penulisan naskah dialog, audio/podcast, dan retorika persuasi.',
                'study_strategy' => 'Ikuti kelompok belajar diskusi (peer teaching), ucapkan konsep inti dengan suara pelan, rekam poin ringkas, dan aktif tanya-jawab di kelas.',
                'growth_strategy' => 'Kurangi gangguan bising saat belajar dan biasakan membuat ringkasan tertulis agar tidak hanya mengandalkan ingatan dengar.',
                'competency_program' => 'Pelatihan Public Speaking, Debat Ilmiah, & Teknik Moderator Diskusi.',
                'talent_action' => 'Mengasah kemampuan berbicara di depan umum, debat bahasa, atau siaran edukasi/podcast.',
                'subjects' => ['Bahasa Indonesia', 'Bahasa Inggris', 'Sosiologi', 'Pendidikan Pancasila / Hukum'],
                'ekskul' => ['Debat Bahasa / Karya Tulis Ilmiah', 'Jurnalistik / Penyiaran Sekolah', 'Paduan Suara / Teater'],
                'career_fields' => ['Ilmu Komunikasi & Penyiaran', 'Hukum, Diplomasi & Kebijakan Publik', 'Pendidikan & Konseling'],
                'majors' => [
                    ['jurusan' => 'Ilmu Komunikasi / Hubungan Masyarakat', 'fakultas' => 'Ilmu Sosial & Politik', 'alasan' => 'Mengoptimalkan kecakapan komunikasi lisan, persuasi, dan manajemen opini.'],
                    ['jurusan' => 'Ilmu Hukum / Hubungan Internasional', 'fakultas' => 'Hukum & Politik', 'alasan' => 'Sesuai dengan daya nalar argumentatif dan artikulasi pembuktian verbal.'],
                    ['jurusan' => 'Pendidikan Bahasa / Bimbingan dan Konseling', 'fakultas' => 'Ilmu Pendidikan', 'alasan' => 'Menyalurkan kepekaan menyimak dan berdialog empatik dengan peserta didik.'],
                ],
                'professions' => [
                    ['profesi' => 'Public Relations & Corporate Communication', 'deskripsi' => 'Mengelola komunikasi publik, media relations, dan juru bicara lembaga.'],
                    ['profesi' => 'Advokat / Konsultan Hukum / Mediator', 'deskripsi' => 'Mewakili argumen hukum dan memediasi kesepakatan secara persuasif.'],
                    ['profesi' => 'Pendidik / Konselor / Trainer', 'deskripsi' => 'Menjelaskan konsep rumit menjadi pemaparan lisan yang mudah dipahami.'],
                ],
                'key_skills' => ['Public Speaking & Retorika', 'Active Listening', 'Penulisan Naskah & Argumentasi'],
                'alternative_path' => 'Vokasi penyiaran/broadcasting, pariwisata perhotelan, atau pelatihan bahasa profesional.',
                'strengths' => ['Cepat menyerap penjelasan lisan dan materi diskusi interaktif.', 'Komunikatif dalam penyampaian gagasan.', 'Peka terhadap nada dan struktur bahasa.'],
                'growth' => ['Membiasakan diri membuat ringkasan visual/tertulis untuk materi padat angka.', 'Menjaga fokus di ruang kelas yang ramai.'],
            ],
            'vak:KINESTETIK' => [
                'label' => 'Kinestetik (Tactile-Kinesthetic Modality)',
                'short_role' => 'Menyerap materi paling efektif melalui praktik langsung, eksperimen, simulasi fisik, dan latihan nyata.',
                'summary_insight' => 'Pemahaman melekat kuat ketika siswa menyentuh objek, mengerjakan latihan langkah demi langkah, atau terlibat simulasi peran.',
                'talent_focus' => 'Kecerdasan gerak terampil, ketahanan aktivitas lapangan, simulasi mekanik, dan pemecahan soal berbasis praktik.',
                'academic_readiness' => 'Unggul pada praktikum laboratorium IPA, praktik TIK/komputer, olahraga/PJOK, proyek rekayasa, dan karya lapangan.',
                'social_style' => 'Praktis, suka kegiatan bersama yang aktif bergerak, dan belajar cepat lewat contoh tindakan nyata.',
                'leadership_style' => 'Memimpin dengan memberi teladan tindakan langsung di lapangan (*lead by action*).',
                'creativity_style' => 'Inovasi melalui pembuatan purwarupa (prototype), eksperimen produk fisik, dan simulasi gerak.',
                'study_strategy' => 'Terapkan belajar dengan praktik langsung soal latihan, buat model/alat peraga nyata, gunakan teknik belajar fokus 25 menit + jeda gerak 5 menit (Pomodoro).',
                'growth_strategy' => 'Latih daya tahan membaca teks teoritis dengan menandai poin penting menggunakan gerakan tangan/catatan singkat agar tidak cepat bosan.',
                'competency_program' => 'Pendampingan Project-Based Learning (PjBL) & Manajemen Fokus Belajar Aktif.',
                'talent_action' => 'Mengikuti proyek praktikum sains/teknologi, olahraga terarah, atau pembuatan produk kreatif.',
                'subjects' => ['PJOK / Keolahragaan', 'Praktikum Fisika / Kimia / Biologi', 'Prakarya & Kewirausahaan', 'Informatika Terapan'],
                'ekskul' => ['Pramuka / Paskibra / PMR', 'Olahraga Prestasi (Futsal/Basket/Badminton/Atletik)', 'Robotik / Keterampilan Teknis'],
                'career_fields' => ['Teknik, Rekayasa & Lapangan', 'Ilmu Keolahragaan, Fisioterapi & Kedokteran', 'Kuliner, Hospitality & Manajemen Operasional'],
                'majors' => [
                    ['jurusan' => 'Ilmu Keolahragaan / Fisioterapi / Kedokteran', 'fakultas' => 'Kedokteran & Ilmu Kesehatan', 'alasan' => 'Memanfaatkan keterampilan motorik halus/kasar dan praktik klinis langsung.'],
                    ['jurusan' => 'Teknik Mesin / Teknik Sipil / Rekayasa Manufaktur', 'fakultas' => 'Teknik', 'alasan' => 'Menuntut keterlibatan langsung merancang, merakit, dan menguji perangkat fisik.'],
                    ['jurusan' => 'Agroteknologi / Pariwisata & Perhotelan', 'fakultas' => 'Pertanian / Vokasi Pariwisata', 'alasan' => 'Mengutamakan kerja lapangan aktif dan pelayanan operasional nyata.'],
                ],
                'professions' => [
                    ['profesi' => 'Fisioterapis / Tenaga Medis Praktisi', 'deskripsi' => 'Menangani rehabilitasi fisik dan tindakan pemeriksaan medis langsung.'],
                    ['profesi' => 'Field Engineer / Insinyur Proyek Lapangan', 'deskripsi' => 'Mengawasi pembangunan konstruksi, kelistrikan, atau instalasi mesin di lapangan.'],
                    ['profesi' => 'Pelatih Olahraga / Instruktur Teknik', 'deskripsi' => 'Melatih teknik fisik terukur dan keterampilan terapan peserta didik.'],
                ],
                'key_skills' => ['Koordinasi Motorik & Praktikum', 'Problem Solving Lapangan', 'Disiplin Stamina Kerja'],
                'alternative_path' => 'Pendidikan tinggi vokasi (Politeknik), sekolah kedinasan lapangan, atau sertifikasi keahlian teknis.',
                'strengths' => ['Cepat menguasai materi yang dipraktikkan langsung.', 'Tangkas dalam kerja proyek dan simulasi nyata.', 'Energik dalam kegiatan eksperimen dan lapangan.'],
                'growth' => ['Melatih ketenangan duduk menyimak teori konseptual berdurasi panjang.', 'Membiasakan merangkum konsep tertulis setelah sesi praktik.'],
            ],

            // --- RIASEC ---
            'riasec:R' => [
                'label' => 'Realistic (Praktikal, Teknis & Lapangan)',
                'short_role' => 'Menyukai kerja nyata dengan perangkat teknis, mesin, sistem fisik, konstruksi, dan aktivitas lapangan.',
                'summary_insight' => 'Minat vokasional terarah pada aktivitas hands-on yang terukur, konkret, memperbaiki perangkat, atau bekerja dengan lingkungan alam/teknik.',
                'talent_focus' => 'Ketangkasan teknis, pengoperasian perangkat, keahlian mekanis, dan orientasi solusi konkret.',
                'academic_readiness' => 'Kuat dalam pemahaman materi terapan seperti Fisika Terapan, Informatika Jaringan/Hardware, Geografi Lapangan, dan Prakarya.',
                'social_style' => 'Cenderung praktis, lebih menghargai hasil kerja nyata daripada basa-basi teoritis.',
                'leadership_style' => 'Memimpin secara langsung melalui eksekusi tugas lapangan dan pembagian kerja teknis yang jelas.',
                'creativity_style' => 'Rancang bangun purwarupa (prototype), modifikasi alat, dan solusi teknis efisiensi peralatan.',
                'study_strategy' => 'Hubungkan setiap konsep sains dan matematika dengan cara kerja mesin, jaringan fisik, atau proyek rancang bangun nyata.',
                'growth_strategy' => 'Perkuat kemampuan dokumentasi laporan teknis tertulis serta komunikasi presentasi tim.',
                'competency_program' => 'Pelatihan Elektronika Dasar, Robotika, / Teknik Jaringan Komputer.',
                'talent_action' => 'Mengerjakan proyek rakit perangkat, pemeliharaan sarana teknis, atau lomba keterampilan teknik.',
                'subjects' => ['Fisika', 'Matematika Tingkat Lanjut', 'Informatika', 'Geografi'],
                'ekskul' => ['Pramuka', 'Robotik / IT Hardware Club', 'Pecinta Alam / Olahraga'],
                'career_fields' => ['Teknik & Rekayasa Industri', 'Teknologi Infrastruktur & Jaringan', 'Pertanian Modern & Konservasi Lapangan'],
                'majors' => [
                    ['jurusan' => 'Teknik Elektro / Teknik Mesin', 'fakultas' => 'Fakultas Teknik', 'alasan' => 'Sesuai penuh dengan minat merakit, menganalisis kelistrikan, mesin, dan otomasi industri.'],
                    ['jurusan' => 'Teknik Sipil / Teknik Geodesi', 'fakultas' => 'Fakultas Teknik Sipil & Perencanaan', 'alasan' => 'Mengakomodasi minat kerja proyek konstruksi dan pemetaan lapangan fisik.'],
                    ['jurusan' => 'Agroteknologi / Teknik Informatika (Jaringan & IoT)', 'fakultas' => 'Pertanian / Teknologi Informasi', 'alasan' => 'Menyalurkan orientasi kerja alat nyata berbasis teknologi terapan dan lingkungan.'],
                ],
                'professions' => [
                    ['profesi' => 'Mechanical / Electrical Engineer', 'deskripsi' => 'Merancang, menguji, dan memelihara sistem mesin serta kelistrikan industri modern.'],
                    ['profesi' => 'Network & Hardware Infrastructure Engineer', 'deskripsi' => 'Membangun dan menjaga keandalan jaringan server, fiber optik, dan perangkat IoT.'],
                    ['profesi' => 'Civil Project / Construction Engineer', 'deskripsi' => 'Mengelola pembangunan sarana fisik, jembatan, dan gedung terstandar keselamatan.'],
                ],
                'key_skills' => ['Keselamatan Kerja & Teknik', 'Matematika Terapan', 'Analisis Kerusakan Perangkat'],
                'alternative_path' => 'Politeknik Negeri (D3/D4 Rekayasa Teknik), Sekolah Kedinasan Transportasi/Geofisika, atau Akademi Penerbangan/Pelayaran.',
                'strengths' => ['Berorientasi pada hasil kerja fisik yang nyata dan terukur.', 'Tertarik pada cara kerja alat dan teknologi terapan.', 'Tangguh menghadapi tugas lapangan.'],
                'growth' => ['Meningkatkan kenyamanan dalam presentasi konseptual dan penulisan laporan administrasi.', 'Melatih koordinasi interpersonal dengan tim non-teknis.'],
            ],
            'riasec:I' => [
                'label' => 'Investigative (Analitis, Ilmiah & Riset)',
                'short_role' => 'Menyukai investigasi data, pembuktian logis, riset laboratorium sains, dan pemecahan masalah kompleks.',
                'summary_insight' => 'Minat vokasional didorong oleh rasa ingin tahu intelektual tinggi untuk menemukan penyebab ilmiah di balik fenomena.',
                'talent_focus' => 'Penalaran abstrak, riset ilmiah, eksperimen sains, analisis algoritma data, dan pemecahan masalah rasional.',
                'academic_readiness' => 'Menonjol ketika menghadapi materi sains mendalam (Matematika, Biologi, Kimia, Fisika, Informatika).',
                'social_style' => 'Mandiri dalam berpikir kritis, selektif memilih diskusi berbobot intelektual tinggi.',
                'leadership_style' => 'Kepemimpinan berbasis kepakaran ilmu, data empiris, dan argumen objektif.',
                'creativity_style' => 'Penemuan metode riset baru, pemodelan matematika, dan pengembangan sistem kecerdasan komputasional.',
                'study_strategy' => 'Pelajari materi hingga memahami prinsip dasar dan hukum sebab-akibatnya; latih analisis studi kasus dan soal olimpiade/HOTS.',
                'growth_strategy' => 'Biasakan mengomunikasikan temuan riset yang rumit menjadi bahasa sederhana bagi masyarakat umum.',
                'competency_program' => 'Pembinaan Karya Ilmiah Remaja (KIR), Olimpiade Sains Nasional (OSN), & Pengolahan Data.',
                'talent_action' => 'Melakukan proyek riset kecil sekolah, coding algoritma, atau eksperimen laboratorium sains.',
                'subjects' => ['Matematika Tingkat Lanjut', 'Biologi', 'Kimia', 'Fisika / Informatika'],
                'ekskul' => ['Kelompok Ilmiah Remaja (KIR)', 'Olimpiade Sains (OSN)', 'Coding / Cyber Security Club'],
                'career_fields' => ['Sains Data, AI & Ilmu Komputer', 'Kedokteran, Farmasi & Biomedis', 'Riset Sains Alam & Aktuaria'],
                'majors' => [
                    ['jurusan' => 'Ilmu Komputer / Teknik Informatika', 'fakultas' => 'Ilmu Komputer & Teknologi Informasi', 'alasan' => 'Memadukan logika matematika, pengembangan algoritma, dan pemecahan masalah berbasis riset digital.'],
                    ['jurusan' => 'Pendidikan Dokter / Farmasi / Bioteknologi', 'fakultas' => 'Kedokteran & Farmasi', 'alasan' => 'Menjawab rasa ingin tahu ilmiah mengenai anatomi, biokimia, dan diagnostik klinis berbasis bukti.'],
                    ['jurusan' => 'Statistika / Sains Data / Ilmu Aktuaria', 'fakultas' => 'Matematika & Ilmu Pengetahuan Alam (FMIPA)', 'alasan' => 'Mengoptimalkan kejelian menganalisis pola angka, probabilitas, dan permodelan risiko ilmiah.'],
                ],
                'professions' => [
                    ['profesi' => 'Data Scientist / AI & Machine Learning Engineer', 'deskripsi' => 'Membangun model prediktif berbasis data dan algoritma komputasi modern.'],
                    ['profesi' => 'Dokter / Peneliti Farmakologi & Medis', 'deskripsi' => 'Mendiagnosis masalah kesehatan berbasis bukti laboratorium dan riset klinis.'],
                    ['profesi' => 'Software Architect / Cyber Security Analyst', 'deskripsi' => 'Merancang sistem komputasi berkeamanan tinggi dan menelusuri kerentanan teknis.'],
                ],
                'key_skills' => ['Metodologi Riset Ilmiah', 'Logika Matematis & Statistik', 'Pemikiran Kritis Bebas Bias'],
                'alternative_path' => 'Jalur Prestasi OSN/KIR menuju PTN unggulan atau program sarjana sains murni dan kedinasan STIS/SSN.',
                'strengths' => ['Kemampuan analisis masalah kompleks secara rasional dan mendalam.', 'Kemandirian belajar tinggi terhadap literatur ilmiah.', 'Teliti membuktikan kebenaran berbasis data.'],
                'growth' => ['Mengasah ketrampilan persuasif saat menyampaikan gagasan kepada khalayak luas.', 'Melatih ketangkasan eksekusi bisnis tanpa terlalu lama menganalisis risiko.'],
            ],
            'riasec:A' => [
                'label' => 'Artistic (Kreatif, Estetik & Ekspresif)',
                'short_role' => 'Menyukai penciptaan karya seni visual, desain, tulisan kreatif, musik, fotografi, dan ekspresi orisinal.',
                'summary_insight' => 'Minat karier berkembang optimal dalam lingkungan bebas yang menghargai imajinasi, inovasi gaya, dan kepekaan estetika.',
                'talent_focus' => 'Imajinasi kreatif, komposisi warna dan bentuk, penulisan ekspresif, seni pertunjukan, dan produksi media.',
                'academic_readiness' => 'Menunjukkan kualitas unik dalam tugas berbasis esai kreatif, desain presentasi, sastra, seni budaya, dan media digital.',
                'social_style' => 'Ekspresif, peka rasa, terbuka pada ide baru, dan kurang menyukai rutinitas birokratis yang kaku.',
                'leadership_style' => 'Kepemimpinan visioner-kreatif yang memicu inspirasi orisinal di tim proyek kreatif.',
                'creativity_style' => 'Orisinalitas konsep visual, naratif, audio, serta penyampaian pesan estetis.',
                'study_strategy' => 'Ubah catatan materi menjadi ilustrasi visual, narasi puitis/cerita kontekstual, serta proyek video atau desain.',
                'growth_strategy' => 'Latih manajemen deadline proyek kreatif dan pembiasaan kerja administratif yang teratur.',
                'competency_program' => 'Kurasi Portofolio Seni/Desain (Syarat SNBP/SNBT FSRD) & Produksi Media Kreatif.',
                'talent_action' => 'Membangun portofolio karya desain/sastra/musik untuk kompetisi FLS2N dan seleksi portofolio PTN.',
                'subjects' => ['Seni Budaya', 'Bahasa Indonesia', 'Bahasa Inggris', 'Informatika / Sosiologi'],
                'ekskul' => ['Seni Rupa / Musik / Teater', 'Jurnalistik & Desain Grafis', 'Sinematografi / Fotografi'],
                'career_fields' => ['Desain Komunikasi Visual & Arsitektur', 'Film, Animasi & Sastra Kreatif', 'Musik, Seni Pertunjukan & Periklanan'],
                'majors' => [
                    ['jurusan' => 'Desain Komunikasi Visual (DKV) / Desain Produk', 'fakultas' => 'Seni Rupa & Desain (FSRD)', 'alasan' => 'Mengubah imajinasi visual dan empati pesan menjadi karya komunikasi grafis dan produk modern.'],
                    ['jurusan' => 'Arsitektur / Desain Interior', 'fakultas' => 'Teknik / Seni Desain', 'alasan' => 'Menyinergikan kepekaan estetika ruang dengan kebutuhan fungsi manusia.'],
                    ['jurusan' => 'Film, Televisi & Animasi / Sastra & Penulisan Kreatif', 'fakultas' => 'Media Rekam / Ilmu Budaya', 'alasan' => 'Menyalurkan bakat bercerita, pengarahan visual, dan ekspresi artistik naratif.'],
                ],
                'professions' => [
                    ['profesi' => 'Art Director / Graphic & Motion Designer', 'deskripsi' => 'Menentukan arah visual merek, kampanye kreatif, dan animasi digital.'],
                    ['profesi' => 'Content Writer / Creative Scriptwriter', 'deskripsi' => 'Meramu naskah kampanye, cerita media digital, dan penulisan editorial bermakna.'],
                    ['profesi' => 'Arsitek Konsep / Desainer Interior', 'deskripsi' => 'Merancang estetika dan kenyamanan fungsi ruang publik maupun hunian.'],
                ],
                'key_skills' => ['Kurasi Portofolio Kreatif', 'Perangkat Lunak Desain/Audio', 'Manajemen Waktu Proyek'],
                'alternative_path' => 'Lengkapi portofolio karya asli untuk seleksi jalur SNBP/SNBT bidang Seni & Desain atau masuk industri kreatif digital.',
                'strengths' => ['Orisinalitas ide yang kaya dan tidak terikat pola kaku.', 'Kepekaan estetika dan ekspresi bahasa/visual.', 'Energi tinggi saat berkarya kreatif.'],
                'growth' => ['Membiasakan ketertiban administratif dan kepatuhan pada tenggat waktu rutin.', 'Membangun keuletan pada mata pelajaran eksakta dasar.'],
            ],
            'riasec:S' => [
                'label' => 'Social (Pemberdayaan, Edukasi & Kemanusiaan)',
                'short_role' => 'Menyukai aktivitas membantu sesama, mengajar, membimbing, konseling, pelayanan kesehatan, dan kerja sosial.',
                'summary_insight' => 'Kepuasan karier bersumber dari keterlibatan emosional positif, mendengarkan orang lain, dan memberi dampak bagi kesejahteraan sesama.',
                'talent_focus' => 'Empati interpersonal, keterampilan membimbing, pengajaran, pelayanan kesehatan/publik, dan mediasi konflik.',
                'academic_readiness' => 'Termotivasi tinggi pada pembelajaran humaniora, sosiologi, biologi kesehatan, psikologi sosial, serta diskusi kelompok.',
                'social_style' => 'Hangat, komunikatif, pendengar yang baik, kooperatif, dan peduli terhadap harmoni kelompok.',
                'leadership_style' => 'Kepemimpinan pelayan (servant leadership) yang memberdayakan anggota tim secara inklusif.',
                'creativity_style' => 'Merancang metode pendampingan, program pengabdian masyarakat, dan edukasi ramah anak/remaja.',
                'study_strategy' => 'Optimalkan metode peer-teaching (saling mengajari teman) dan kaitkan pelajaran dengan manfaat nyata bagi kehidupan masyarakat.',
                'growth_strategy' => 'Latih kemampuan menetapkan batasan emosional sehat (healthy boundaries) serta berani mengambil keputusan tegas berbasis logika.',
                'competency_program' => 'Pelatihan Konselor Sebaya, Pertolongan Pertama (PMR), & Komunikasi Empatik.',
                'talent_action' => 'Aktif dalam program kerelawanan, PMR/KKR, OSIS seksi sosial/keagamaan, atau mentor belajar sebaya.',
                'subjects' => ['Sosiologi', 'Biologi', 'Bahasa Indonesia', 'Antropologi / Pendidikan Pancasila'],
                'ekskul' => ['PMR / KKR (Kesehatan Remaja)', 'Rohis / Kerohanian & Bakti Sosial', 'OSIS / Konselor Sebaya (PIK-R)'],
                'career_fields' => ['Psikologi & Bimbingan Konseling', 'Kesehatan Masyarakat, Kedokteran & Keperawatan', 'Pendidikan & Pembangunan Sosial'],
                'majors' => [
                    ['jurusan' => 'Psikologi / Bimbingan dan Konseling (BK)', 'fakultas' => 'Psikologi / Ilmu Pendidikan', 'alasan' => 'Menyalurkan kepekaan empati dan minat memahami perilaku manusia secara profesional.'],
                    ['jurusan' => 'Ilmu Keperawatan / Kesehatan Masyarakat / Kedokteran', 'fakultas' => 'Kedokteran & Ilmu Kesehatan', 'alasan' => 'Mendukung misi pelayanan kesehatan, edukasi preventif, dan kepedulian kemanusiaan.'],
                    ['jurusan' => 'Ilmu Kesejahteraan Sosial / Pendidikan Guru (PGSD/Mapel)', 'fakultas' => 'Ilmu Sosial / Kependidikan', 'alasan' => 'Memperkuat dampak pemberdayaan komunitas dan pembinaan generasi pelajar.'],
                ],
                'professions' => [
                    ['profesi' => 'Psikolog Pendidikan / Konselor Remaja (BK)', 'deskripsi' => 'Mendampingi tumbuh kembang mental, peminatan karier, dan kesejahteraan peserta didik.'],
                    ['profesi' => 'Perawat Profesional / Tenaga Kesehatan Masyarakat', 'deskripsi' => 'Memberikan asuhan klinis dan edukasi kesehatan bagi pasien serta masyarakat.'],
                    ['profesi' => 'People & HR Development / Community Lead', 'deskripsi' => 'Mengembangkan kapabilitas tim dan program tanggung jawab sosial lembaga.'],
                ],
                'key_skills' => ['Empati & Konseling Aktif', 'Komunikasi Persuasif-Inklusif', 'Manajemen Batasan Emosi'],
                'alternative_path' => 'Poltekkes Kemenkes, jalur beasiswa pendidikan keguruan, atau program pemberdayaan komunitas.',
                'strengths' => ['Kepekaan sosial dan kemampuan membangun kepercayaan teman sebaya.', 'Sabar membimbing dan berkolaborasi.', 'Termotivasi oleh pekerjaan bermakna kemanusiaan.'],
                'growth' => ['Menjaga batasan diri agar tidak mudah lelah emosional memikirkan masalah orang lain.', 'Berlatih tegas saat memimpin kelompok.'],
            ],
            'riasec:E' => [
                'label' => 'Enterprising (Kepemimpinan, Bisnis & Persuasi)',
                'short_role' => 'Menyukai memimpin organisasi, bernegosiasi, berwirausaha, pemasaran strategis, dan mengambil inisiatif.',
                'summary_insight' => 'Minat vokasional kuat pada pencapaian target, manajemen sumber daya manusia, komunikasi publik, dan dunia bisnis/ekonomi.',
                'talent_focus' => 'Keberanian berbicara di depan umum, negosiasi bisnis, kepemimpinan eksekutif, dan kejelian melihat peluang.',
                'academic_readiness' => 'Antusias pada materi Ekonomi, Kewirausahaan, Sosiologi Bisnis, Bahasa/Retorika, dan studi kasus manajemen.',
                'social_style' => 'Percaya diri, proaktif membuka jaringan baru (networking), persuasif, dan dinamis.',
                'leadership_style' => 'Kepemimpinan berorientasi target yang mampu mendelegasikan peran dan menggerakkan visi organisasi.',
                'creativity_style' => 'Inovasi model usaha, strategi pemasaran modern, dan penyusunan kampanye persuasi.',
                'study_strategy' => 'Gunakan studi kasus perusahaan nyata, simulasi debat/presentasi kelas, serta aktif memimpin kelompok proyek.',
                'growth_strategy' => 'Seimbangkan keberanian mengambil keputusan cepat dengan kedisiplinan memeriksa data faktual dan detail administrasi.',
                'competency_program' => 'Pelatihan Kepemimpinan Siswa, Business Plan Kewirausahaan, & Digital Marketing.',
                'talent_action' => 'Memimpin kepanitiaan sekolah, merintis usaha siswa (PKWU), atau mengikuti lomba debat & business plan.',
                'subjects' => ['Ekonomi', 'Sosiologi', 'Bahasa Inggris', 'Matematika'],
                'ekskul' => ['OSIS / MPK (Kepemimpinan)', 'Kewirausahaan Muda / Koperasi Siswa', 'Debat / Pramuka'],
                'career_fields' => ['Manajemen Bisnis & Kewirausahaan', 'Pemasaran Digital & Komunikasi Korporat', 'Hukum Bisnis, Hubungan Internasional & Kebijakan'],
                'majors' => [
                    ['jurusan' => 'Manajemen / Bisnis Digital / Kewirausahaan', 'fakultas' => 'Ekonomi & Bisnis (FEB)', 'alasan' => 'Menyalurkan bakat kepemimpinan organisasi, strategi pasar, dan pengelolaan usaha modern.'],
                    ['jurusan' => 'Ilmu Hukum / Hubungan Internasional', 'fakultas' => 'Hukum & Ilmu Sosial Politik', 'alasan' => 'Mengoptimalkan kemampuan argumentasi, negosiasi strategis, dan advokasi profesional.'],
                    ['jurusan' => 'Ilmu Komunikasi (Pemasaran & PR Korporat)', 'fakultas' => 'Ilmu Komunikasi', 'alasan' => 'Mengasah keahlian persuasi publik dan manajemen citra organisasi.'],
                ],
                'professions' => [
                    ['profesi' => 'Business Development / Founder Usaha', 'deskripsi' => 'Merintis unit bisnis, membangun kemitraan strategis, dan mengembangkan pangsa pasar.'],
                    ['profesi' => 'Digital Marketing Manager / Brand Strategist', 'deskripsi' => 'Merancang kampanye pertumbuhan produk dan manajemen positioning perusahaan.'],
                    ['profesi' => 'Corporate Lawyer / Negosiator Kontrak', 'deskripsi' => 'Menyusun strategi perjanjian hukum bisnis dan diplomasi kemitraan.'],
                ],
                'key_skills' => ['Negosiasi & Networking', 'Literasi Keuangan Bisnis', 'Manajemen Risiko Terukur'],
                'alternative_path' => 'Fakultas Ekonomi vokasi, sekolah bisnis terapan, atau akselerasi wirausaha muda berbasis digital.',
                'strengths' => ['Inisiatif tinggi dan percaya diri tampil di depan publik.', 'Mampu memengaruhi serta mengorganisasikan rekan.', 'Berorientasi pencapaian target dan peluang.'],
                'growth' => ['Melatih kesabaran dalam memeriksa rincian teknis atau administrasi keuangan.', 'Mendengarkan perspektif tim sebelum mengambil keputusan cepat.'],
            ],
            'riasec:C' => [
                'label' => 'Conventional (Terstruktur, Administrasi & Ketelitian Data)',
                'short_role' => 'Menyukai keteraturan sistem, pembukuan keuangan, akurasi angka, pengarsipan, dan kepatuhan standar operasional.',
                'summary_insight' => 'Minat vokasional bertumpu pada kejelasan aturan kerja, keandalan pengolahan data terstruktur, dan tata kelola yang akuntabel.',
                'talent_focus' => 'Ketelitian tinggi (attention to detail), manajemen spreadsheet/basis data, akuntansi, dan verifikasi prosedur.',
                'academic_readiness' => 'Konsisten pada Matematika Keuangan, Akuntansi Ekonomi, Informatika Basis Data, dan penyusunan laporan terstruktur.',
                'social_style' => 'Tertib, dapat dipercaya memegang amanah data atau keuangan, teliti, dan menghargai kepastian aturan.',
                'leadership_style' => 'Kepemimpinan administratif yang menjamin proses kerja berjalan rapih, transparan, dan bebas kesalahan.',
                'creativity_style' => 'Menyusun sistem pengarsipan digital, otomasi rekap spreadsheet, dan efisiensi alur kerja dokumen.',
                'study_strategy' => 'Buat daftar periksa belajar (checklist), tabel ringkasan materi, latihan soal sistematis, dan jadwal rutin terencana.',
                'growth_strategy' => 'Latih fleksibilitas dan kenyamanan berpikir terbuka ketika menghadapi masalah baru yang belum ada SOP bakunya.',
                'competency_program' => 'Pelatihan Akuntansi Dasar, Manajemen Spreadsheet, & Tata Kelola Kearsipan Digital.',
                'talent_action' => 'Menjadi bendahara/sekretaris organisasi/kelas, pengelola administrasi kegiatan, atau lomba olimpiade ekonomi akuntansi.',
                'subjects' => ['Ekonomi (Akuntansi)', 'Matematika', 'Informatika', 'Bahasa Indonesia'],
                'ekskul' => ['Pengurus Keuangan/Sekretariat OSIS', 'Koperasi Siswa', 'IT Office / Data Club'],
                'career_fields' => ['Akuntansi, Auditing & Perpajakan', 'Administrasi Publik & Manajemen Perbankan', 'Manajemen Basis Data & Sistem Informasi Bisnis'],
                'majors' => [
                    ['jurusan' => 'Akuntansi / Ilmu Perpajakan', 'fakultas' => 'Ekonomi & Bisnis', 'alasan' => 'Memanfaatkan kekuatan ketelitian angka, verifikasi laporan keuangan, dan kepatuhan regulasi.'],
                    ['jurusan' => 'Sistem Informasi / Manajemen Informasi & Kearsipan', 'fakultas' => 'Ilmu Komputer / Ilmu Administrasi', 'alasan' => 'Mengubah keterampilan tata kelola terstruktur menjadi desain basis data dan sistem administrasi modern.'],
                    ['jurusan' => 'Administrasi Publik / Manajemen Keuangan Perbankan', 'fakultas' => 'Ilmu Administrasi / Ekonomi', 'alasan' => 'Sesuai dengan karakter tertib SOP, akuntabel, dan terorganisasi.'],
                ],
                'professions' => [
                    ['profesi' => 'Akuntan Publik / Auditor Internal / Konsultan Pajak', 'deskripsi' => 'Menyusun, mengaudit, dan memastikan kepatuhan laporan keuangan perusahaan/instansi.'],
                    ['profesi' => 'Database & Operations Compliance Specialist', 'deskripsi' => 'Menjaga akurasi integritas data operasional dan kepatuhan prosedur lembaga.'],
                    ['profesi' => 'Analis Administrasi Keuangan / Perbankan', 'deskripsi' => 'Mengelola portofolio anggaran, verifikasi transaksi, dan efisiensi administrasi perbankan.'],
                ],
                'key_skills' => ['Ketelitian Verifikasi Data', 'Spreadsheet & Akuntansi Digital', 'Adaptabilitas pada Situasi Dinamis'],
                'alternative_path' => 'Sekolah Kedinasan PKN STAN / Administrasi Negara, Poltek Akuntansi, atau sertifikasi brevet pajak dan keuangan.',
                'strengths' => ['Sangat teliti, rapi, dan dapat diandalkan pada tugas data/keuangan.', 'Konsisten mengikuti sistem kerja teratur.', 'Minim kekeliruan prosedural.'],
                'growth' => ['Membiasakan diri mengambil inisiatif di situasi ambigu yang belum punya aturan baku.', 'Melatih fleksibilitas saat perubahan rencana mendadak.'],
            ],

            // --- GARDNER ---
            'gardner:LINGUISTIK' => [
                'label' => 'Kecerdasan Linguistik-Verbal (Kecakapan Kata & Bahasa)',
                'short_role' => 'Unggul mengolah kosa kata, membaca kritis, menulis gagasan, berargumentasi, dan menguasai bahasa.',
                'summary_insight' => 'Kecakapan verbal-linguistik memudahkan siswa merumuskan ide menjadi tulisan maupun penyampaian lisan yang meyakinkan.',
                'talent_focus' => 'Penulisan esai/jurnalistik, literasi sastra, penguasaan bahasa asing, dan kekuatan retorika.',
                'academic_readiness' => 'Kuat dalam rumpun bahasa, sejarah, hukum, komunikasi, dan esai analitis.',
                'social_style' => 'Artikulatif, nyaman bertukar cerita dan berargumentasi secara santun.',
                'leadership_style' => 'Menginspirasi rekan lewat kejelasan visi verbal dan naskah komunikasi yang tertata.',
                'creativity_style' => 'Penulisan kreatif, penyusunan naskah media, debat argumen, dan penerjemahan makna.',
                'study_strategy' => 'Rangkum pelajaran dalam bentuk esai pendek dengan kata-kata sendiri, perluas bacaan, dan ikuti diskusi presentasi.',
                'growth_strategy' => 'Lengkapi pemahaman konsep teks dengan visualisasi grafik atau latihan hitungan kuantitatif dasar.',
                'competency_program' => 'Pelatihan Penulisan Karya Ilmiah, Jurnalistik Siswa, & Debat Dwi-Bahasa.',
                'talent_action' => 'Menulis artikel majalah/portal sekolah, lomba debat bahasa, atau klub literasi perpustakaan.',
                'subjects' => ['Bahasa Indonesia', 'Bahasa Inggris', 'Sejarah', 'Sosiologi'],
                'ekskul' => ['Jurnalistik & Literasi Sekolah', 'English Club / Debat Bahasa', 'Teater / MC Sekolah'],
                'career_fields' => ['Ilmu Hukum & Advokasi', 'Komunikasi, Media & Jurnalistik', 'Bahasa, Sastra & Hubungan Internasional'],
                'majors' => [
                    ['jurusan' => 'Ilmu Hukum / Hubungan Internasional', 'fakultas' => 'Hukum / Sosial Politik', 'alasan' => 'Mengandalkan ketajaman analisis teks aturan, retorika argumen, dan negosiasi bahasa.'],
                    ['jurusan' => 'Ilmu Komunikasi / Jurnalistik', 'fakultas' => 'Ilmu Komunikasi', 'alasan' => 'Mengoptimalkan kelancaran merangkai informasi faktual dan pesan strategis.'],
                    ['jurusan' => 'Sastra / Pendidikan Bahasa Indonesia atau Inggris', 'fakultas' => 'Ilmu Budaya / Pendidikan', 'alasan' => 'Mengembangkan minat sastra, pengajaran bahasa, dan penerjemahan profesional.'],
                ],
                'professions' => [
                    ['profesi' => 'Jurnalis / Editor Media / Copywriter', 'deskripsi' => 'Menghasilkan liputan akurat, penyuntingan naskah, dan penulisan pesan publik.'],
                    ['profesi' => 'Legal Counsel / Diplomat', 'deskripsi' => 'Menyusun kajian hukum tertulis serta melakukan diplomasi antarlembaga.'],
                    ['profesi' => 'Dosen / Guru Bahasa / Penulis Buku', 'deskripsi' => 'Membina kecakapan literasi dan memproduksi bahan ajar berkualitas.'],
                ],
                'key_skills' => ['Penulisan Persuasif-Faktual', 'Literasi Kritis & Multibahasa', 'Retorika Publik'],
                'alternative_path' => 'Vokasi kehumasan, pariwisata pemandu multibahasa, atau sertifikasi penerjemah tersumpah.',
                'strengths' => ['Kosa kata kaya dan struktur kalimat tertata.', 'Mudah menangkap gagasan dari bacaan dan presentasi.', 'Mampu memengaruhi lewat tulisan maupun ucapan.'],
                'growth' => ['Membiasakan pengolahan data numerik-grafik secara teratur.', 'Melatih fokus teknis laboratorium.'],
            ],
            'gardner:LOGIS_MATEMATIS' => [
                'label' => 'Kecerdasan Logis-Matematis (Penalaran & Sains Eksakta)',
                'short_role' => 'Unggul dalam analisis logika sebab-akibat, perhitungan angka, pola algoritmik, dan pembuktian ilmiah.',
                'summary_insight' => 'Kecerdasan logis-matematis memberi ketajaman berpikir deduktif, pemodelan masalah abstrak, dan keandalan komputasi.',
                'talent_focus' => 'Pemecahan masalah kuantitatif, penalaran algoritmik, statistik, dan sains eksakta.',
                'academic_readiness' => 'Kuat dalam Matematika, Fisika, Kimia, Informatika, dan Ekonomi Kuantitatif.',
                'social_style' => 'Objektif, menyukai diskusi berbasis data yang jelas dan terstruktur.',
                'leadership_style' => 'Mengambil keputusan berdasarkan kalkulasi bukti, logika prioritas, dan efisiensi sistem.',
                'creativity_style' => 'Merancang algoritma komputer, sistem otomasi, dan pemodelan solusi ilmiah.',
                'study_strategy' => 'Cari pola hubungan rumus daripada sekadar menghafal, buat diagram alur logika (flowchart), dan kerjakan soal tantangan bertingkat.',
                'growth_strategy' => 'Latih pula empati komunikasi dan kepekaan estetika penyajian agar solusi logis mudah diterima orang lain.',
                'competency_program' => 'Pembinaan Olimpiade Matematika/Informatika (OSN) & Analisis Data.',
                'talent_action' => 'Mengikuti komunitas pemrograman/IT, olimpiade sains eksakta, atau catur/logika.',
                'subjects' => ['Matematika Tingkat Lanjut', 'Informatika', 'Fisika', 'Kimia / Ekonomi'],
                'ekskul' => ['Klub Olimpiade Sains / Matematika', 'IT & Coding Club', 'Karya Ilmiah Remaja'],
                'career_fields' => ['Ilmu Komputer, Software & AI', 'Teknik & Rekayasa Industri', 'Aktuaria, Statistika & Keuangan Kuantitatif'],
                'majors' => [
                    ['jurusan' => 'Teknik Informatika / Ilmu Komputer', 'fakultas' => 'Ilmu Komputer & Teknik', 'alasan' => 'Menyalurkan kecerdasan algoritmik, logika pemrograman, dan rekayasa perangkat lunak.'],
                    ['jurusan' => 'Statistika / Matematika / Ilmu Aktuaria', 'fakultas' => 'FMIPA', 'alasan' => 'Memaksimalkan penalaran probabilitas, pemodelan risiko keuangan, dan riset data.'],
                    ['jurusan' => 'Teknik Industri / Teknik Elektro', 'fakultas' => 'Fakultas Teknik', 'alasan' => 'Menggunakan analisis optimasi sistem, angka, dan proses manufaktur modern.'],
                ],
                'professions' => [
                    ['profesi' => 'Software Engineer / Data Scientist', 'deskripsi' => 'Merancang aplikasi komputasi, mengolah big data, dan membangun sistem AI.'],
                    ['profesi' => 'Aktuaris / Quantitative Financial Analyst', 'deskripsi' => 'Menghitung pemodelan risiko asuransi, investasi, dan stabilitas finansial.'],
                    ['profesi' => 'Systems & Operations Research Engineer', 'deskripsi' => 'Mengoptimalkan efisiensi rantai pasok dan sistem produksi industri.'],
                ],
                'key_skills' => ['Berpikir Komputasional', 'Statistika & Pemodelan Matematis', 'Komunikasi Hasil Teknis ke Awam'],
                'alternative_path' => 'Sekolah Tinggi Ilmu Statistik (STIS), Politeknik Teknik/Informatika, atau sertifikasi Cloud/Data Analytics.',
                'strengths' => ['Penalaran sebab-akibat sistematis dan cepat memahami konsep eksakta.', 'Objektif berbasis bukti data.', 'Tangkas memecahkan teka-teki logis maupun algoritma.'],
                'growth' => ['Mengasah kepekaan sosial dan komunikasi persuasi non-teknis.', 'Memberi ruang istirahat pikiran dari beban analisis terus-menerus.'],
            ],
            'gardner:VISUAL_SPASIAL' => [
                'label' => 'Kecerdasan Visual-Spasial (Desain, Pola & Tata Ruang)',
                'short_role' => 'Unggul memvisualisasikan bentuk 3D, komposisi warna, tata ruang, sketsa gambar, dan navigasi ruang.',
                'summary_insight' => 'Kecerdasan visual-spasial memungkinkan siswa mengonversi konsep abstrak menjadi rancangan gambar, desain, atau struktur ruang.',
                'talent_focus' => 'Perancangan desain grafis, arsitektur ruang, fotografi, komposisi estetika, dan visualisasi 3D.',
                'academic_readiness' => 'Kuat pada Matematika Geometri, Seni Rupa, Desain Grafis Informatika, dan Geografi/Pemetaan.',
                'social_style' => 'Mengapresiasi kerapian visual, mampu mengekspresikan ide secara gambar maupun sketsa.',
                'leadership_style' => 'Mengarahkan tim dengan gambaran visi konkret berupa blueprint atau storyboard.',
                'creativity_style' => 'Memproduksi desain komunikasi visual, ilustrasi digital, sketsa arsitektur, dan fotografi estetis.',
                'study_strategy' => 'Visualisasikan materi ke dalam sketsa diagram, infografis, warna pengelompokan, dan permodelan bentuk.',
                'growth_strategy' => 'Lengkapi rancangan visual dengan uraian argumentasi tertulis atau presentasi lisan yang meyakinkan.',
                'competency_program' => 'Pelatihan Desain Komunikasi Visual (UI/UX & CAD) & Kurasi Portofolio.',
                'talent_action' => 'Mengasah karya ilustrasi, fotografi, pemetaan ruang, atau mengikuti lomba FLS2N Seni Desain.',
                'subjects' => ['Seni Rupa & Desain', 'Informatika', 'Matematika Geometri', 'Geografi'],
                'ekskul' => ['Desain Grafis & Multimedia', 'Fotografi / Sinematografi', 'Jurnalistik Layout'],
                'career_fields' => ['Arsitektur & Tata Kota', 'Desain Komunikasi Visual & UI/UX Digital', 'Geomatika & Desain Produk Industri'],
                'majors' => [
                    ['jurusan' => 'Arsitektur / Perencanaan Wilayah & Kota', 'fakultas' => 'Teknik & Perencanaan', 'alasan' => 'Mengoptimalkan kemampuan imajinasi ruang 3 dimensi dan harmoni struktur lingkungan.'],
                    ['jurusan' => 'Desain Komunikasi Visual (DKV) / Desain Produk', 'fakultas' => 'Seni Rupa & Desain', 'alasan' => 'Menyalurkan ketajaman komposisi warna, estetika visual, dan komunikasi produk.'],
                    ['jurusan' => 'Teknik Geodesi & Geomatika / Sistem Informasi', 'fakultas' => 'Teknik / Ilmu Komputer', 'alasan' => 'Memanfaatkan kepekaan peta spasial atau desain antarmuka pengguna modern.'],
                ],
                'professions' => [
                    ['profesi' => 'Arsitek / Perancang Interior & Lanskap', 'deskripsi' => 'Merancang gedung, kawasan ramah lingkungan, dan tata interior fungsional.'],
                    ['profesi' => 'UI/UX Product Designer / Visual Artist', 'deskripsi' => 'Menciptakan desain visual aplikasi dan media komunikasi digital masa kini.'],
                    ['profesi' => 'GIS (Geographic Information System) Specialist', 'deskripsi' => 'Mengolah pemetaan satelit dan visualisasi tata ruang wilayah.'],
                ],
                'key_skills' => ['Pemodelan 3D & CAD/Desain', 'Estetika Tata Letak', 'Komunikasi Konsep Lisan'],
                'alternative_path' => 'Vokasi desain multimedia, animasi 3D, atau pemetaan survei digital.',
                'strengths' => ['Imajinasi visual kuat dalam membaca bentuk, proporsi, dan ruang.', 'Kreatif merangkum ide abstrak menjadi gambar.', 'Peka pada detail estetika visual.'],
                'growth' => ['Membiasakan ketelitian dokumentasi teks atau perhitungan numerik pelengkap desain.', 'Melatih ketenangan saat presentasi formal.'],
            ],
            'gardner:KINESTETIK' => [
                'label' => 'Kecerdasan Kinestetik-Jasmani (Motorik & Aktivitas Fisik)',
                'short_role' => 'Unggul dalam koordinasi gerakan tubuh, olahraga, praktik alat lab, kerajinan tangan, dan simulasi nyata.',
                'summary_insight' => 'Kecerdasan kinestetik membuat siswa belajar terbaik lewat keterlibatan fisik, ketangkasan tangan, dan pengalaman langsung.',
                'talent_focus' => 'Keterampilan motorik halus/kasar, prestasi olahraga, seni tari/peran, serta praktik teknik/medis.',
                'academic_readiness' => 'Kuat dalam PJOK, praktikum IPA/Biologi/Kimia, Prakarya, serta proyek lapangan langsung.',
                'social_style' => 'Aktif bergerak, suka kerja kolaboratif lapangan dan demonstrasi nyata.',
                'leadership_style' => 'Memimpin secara langsung lewat keteladanan fisik dan kekompakan tim di lapangan.',
                'creativity_style' => 'Merancang karya tangan, koreografi gerak, alat peraga nyata, dan eksekusi lapangan.',
                'study_strategy' => 'Belajar sambil mempraktikkan langsung, buat maket atau model, dan selipkan jeda bergerak tiap 25-30 menit.',
                'growth_strategy' => 'Tingkatkan pembiasaan menyimak materi abstrak tertulis tanpa cepat terdistraksi gelisah.',
                'competency_program' => 'Pembinaan Olahraga Prestasi, Keterampilan Praktikum Lab, & P3K Terapan.',
                'talent_action' => 'Berprestasi di ekstrakurikuler olahraga, Paskibra, seni tari, atau keterampilan praktik bengkel/lab.',
                'subjects' => ['PJOK / Ilmu Keolahragaan', 'Biologi Anatomi', 'Prakarya', 'Fisika Praktikum'],
                'ekskul' => ['Cabang Olahraga (O2SN)', 'Paskibra / Pramuka / PMR', 'Seni Tari / Teater Fisik'],
                'career_fields' => ['Ilmu Keolahragaan & Fisioterapi', 'Kedokteran Praktik, Bedah & Kebidanan/Keperawatan', 'Rekayasa Manufaktur, Seni Pertunjukan & Kuliner'],
                'majors' => [
                    ['jurusan' => 'Ilmu Keolahragaan / Pendidikan Kepelatihan / Fisioterapi', 'fakultas' => 'Keolahragaan & Kesehatan', 'alasan' => 'Mengoptimalkan kecakapan anatomi gerak, performa atletik, dan rehabilitasi fisik.'],
                    ['jurusan' => 'Teknik Mesin / Teknik Manufaktur / Kebidanan-Keperawatan', 'fakultas' => 'Teknik / Kesehatan', 'alasan' => 'Memerlukan kecekatan tangan terampil dalam prosedur lapangan maupun klinis.'],
                    ['jurusan' => 'Seni Tari / Teater / Tata Boga & Perhotelan', 'fakultas' => 'Seni Pertunjukan / Pariwisata', 'alasan' => 'Menyalurkan ekspresi tubuh, keterampilan tangan terukur, dan pelayanan aktif.'],
                ],
                'professions' => [
                    ['profesi' => 'Fisioterapis / Sport Scientist', 'deskripsi' => 'Membantu pemulihan gerak fisik serta merancang program performa olahraga berbasis sains.'],
                    ['profesi' => 'Praktisi Medis / Paramedis Terampil', 'deskripsi' => 'Melaksanakan tindakan klinis dan penanganan darurat secara presisi.'],
                    ['profesi' => 'Pelatih Olahraga / Field Technician Profesional', 'deskripsi' => 'Melatih ketangkasan fisik atau merakit perangkat lapangan teknis.'],
                ],
                'key_skills' => ['Ketahanan Stamina & Presisi Gerak', 'Keselamatan Kerja Lapangan', 'Fokus Belajar Teoritis Terjadwal'],
                'alternative_path' => 'Akademi Keolahragaan, Poltekkes jurusan Terapi Fisik, Sekolah Kedinasan Lapangan, atau Vokasi Kuliner/Manufaktur.',
                'strengths' => ['Koordinasi tubuh dan keterampilan tangan sangat baik.', 'Tangkas saat praktik langsung atau eksperimen fisik.', 'Berstamina aktif untuk aktivitas lapangan.'],
                'growth' => ['Membiasakan ketenangan membaca teks teoretis atau menyimak diskusi panjang.', 'Mencatat ringkasan usai praktik.'],
            ],
            'gardner:MUSIKAL' => [
                'label' => 'Kecerdasan Musikal-Ritmik (Irama, Nada & Harmoni Audio)',
                'short_role' => 'Unggul dalam kepekaan nada, ketukan ritme, komposisi melodi, dan pemrosesan suara.',
                'summary_insight' => 'Kecerdasan musikal membantu siswa mengenali pola ritmik, mengingat struktur melalui irama, serta mengolah produksi audio.',
                'talent_focus' => 'Vokal, penguasaan instrumen musik, aransemen audio digital, dan kepekaan intonasi akustik.',
                'academic_readiness' => 'Kuat dalam Seni Musik, Bahasa (pelafalan/intonasi), serta terbantu memahami pola berirama termasuk matematika ritmik.',
                'social_style' => 'Peka suasana hati lingkungan, mudah berkolaborasi dalam ansambel atau kerja tim harmonis.',
                'leadership_style' => 'Menjaga kekompakan ritme kerja tim layaknya dirigen yang mengharmoniskan peran anggota.',
                'creativity_style' => 'Penciptaan musik, desain tata suara film/digital, lagu edukasi, dan pertunjukan audio.',
                'study_strategy' => 'Ubah fakta hafalan menjadi jembatan ritme atau akronim berima; gunakan musik instrumental tenang tanpa lirik untuk membantu fokus.',
                'growth_strategy' => 'Jaga keteraturan jadwal agar fokus belajar akademik lain tetap seimbang dengan eksplorasi musik.',
                'competency_program' => 'Produksi Musik Digital (DAW), Teknik Vokal Paduan Suara, & Desain Audio.',
                'talent_action' => 'Mengikuti paduan suara, band sekolah, FLS2N bidang musik/vokal, atau penataan suara acara.',
                'subjects' => ['Seni Musik / Budaya', 'Bahasa Inggris', 'Bahasa Indonesia', 'Fisika Akustik / Informatika'],
                'ekskul' => ['Paduan Suara / Ansambel Musik Sekolah', 'Band / Musik Tradisional', 'Tim Produksi Audio & Multimedia'],
                'career_fields' => ['Seni Musik & Produksi Audio Digital', 'Sound Engineering & Industri Broadcast', 'Terapi Musik & Pendidikan Seni'],
                'majors' => [
                    ['jurusan' => 'Seni Musik / Penciptaan Musik', 'fakultas' => 'Seni Pertunjukan', 'alasan' => 'Mengembangkan teknik komposisi, harmoni vokal, dan penguasaan instrumen profesional.'],
                    ['jurusan' => 'Teknologi Audio / Produksi Media Rekam', 'fakultas' => 'Media Rekam / Ilmu Komunikasi', 'alasan' => 'Menyalurkan kepekaan telinga pada tata suara film, game, dan penyiaran.'],
                    ['jurusan' => 'Pendidikan Seni Musik / Psikologi (Peminatan Terapi Seni)', 'fakultas' => 'Kependidikan / Psikologi', 'alasan' => 'Memanfaatkan musik untuk pembelajaran kreatif maupun pemulihan emosi manusia.'],
                ],
                'professions' => [
                    ['profesi' => 'Sound Designer / Audio Engineer', 'deskripsi' => 'Merancang kualitas akustik rekaman, musik film, animasi, dan pertunjukan.'],
                    ['profesi' => 'Music Producer / Komposer', 'deskripsi' => 'Menggubah aransemen musik orisinal untuk media digital dan seni pertunjukan.'],
                    ['profesi' => 'Pendidik Seni Musik / Pelatih Paduan Suara', 'deskripsi' => 'Membina bakat musik generasi pelajar secara terstruktur.'],
                ],
                'key_skills' => ['Aransemen & Produksi Audio Digital', 'Kolaborasi Ansambel', 'Manajemen Waktu Belajar Terstruktur'],
                'alternative_path' => 'Vokasi penyiaran & tata suara, manajemen acara musik, atau sertifikasi audio engineering.',
                'strengths' => ['Kepekaan nada, tempo, dan pelafalan sangat tajam.', 'Peka pada harmoni audio dan suasana emosional.', 'Cepat menghafal pola berirama.'],
                'growth' => ['Membiasakan latihan pemahaman konsep kuantitatif maupun teks padat tanpa iringan audio.', 'Disiplin agenda harian.'],
            ],
            'gardner:INTERPERSONAL' => [
                'label' => 'Kecerdasan Interpersonal (Empati Sosial & Kolaborasi)',
                'short_role' => 'Unggul memahami perasaan orang lain, berkomunikasi efektif, memediasi konflik, dan menggerakkan tim.',
                'summary_insight' => 'Kecerdasan interpersonal merupakan kekuatan utama dalam kepemimpinan kolaboratif, pelayanan publik, dan relasi antarmanusia.',
                'talent_focus' => 'Empati tinggi, komunikasi antarpribadi, diplomasi kelompok, serta motivasi rekan sejawat.',
                'academic_readiness' => 'Kuat dalam Sosiologi, PPKn, Ekonomi Manajemen, Bahasa, dan pembelajaran kooperatif.',
                'social_style' => 'Supel, mudah dipercaya teman, menjadi tempat berbagi cerita sekaligus penyelesai masalah tim.',
                'leadership_style' => 'Kepemimpinan demokratis dan partisipatif yang menyatukan kekuatan tiap anggota.',
                'creativity_style' => 'Inovasi program sosial sekolah, kampanye kebersamaan, dan solusi konflik kreatif.',
                'study_strategy' => 'Belajar paling optimal lewat kelompok diskusi terarah, bertukar tanya-jawab (*peer teaching*), dan studi kasus sosial.',
                'growth_strategy' => 'Sisihkan waktu refleksi mandiri yang hening agar tidak terdistraksi aktivitas sosial secara berlebihan.',
                'competency_program' => 'Pelatihan Kepemimpinan OSIS, Negosiasi Sosial, & Konselor Sebaya.',
                'talent_action' => 'Aktif di OSIS/MPK, PMR, kegiatan sosial komunitas, atau tutor sebaya kelas.',
                'subjects' => ['Sosiologi', 'Pendidikan Pancasila', 'Ekonomi', 'Bahasa Indonesia / Inggris'],
                'ekskul' => ['OSIS / MPK', 'PMR / Konselor Sebaya (PIK-R)', 'Pramuka / Keagamaan'],
                'career_fields' => ['Psikologi & Manajemen SDM (HR)', 'Ilmu Komunikasi & Hubungan Masyarakat', 'Hubungan Internasional, Pendidikan & Kebijakan Publik'],
                'majors' => [
                    ['jurusan' => 'Psikologi / Bimbingan dan Konseling', 'fakultas' => 'Psikologi / Pendidikan', 'alasan' => 'Mengoptimalkan kepekaan memahami perilaku, motivasi, dan kesehatan mental manusia.'],
                    ['jurusan' => 'Ilmu Komunikasi / Hubungan Masyarakat (PR)', 'fakultas' => 'Ilmu Sosial Politik', 'alasan' => 'Menyalurkan kepiawaian menjalin jejaring komunikasi dan resolusi isu publik.'],
                    ['jurusan' => 'Manajemen Sumber Daya Manusia / Hubungan Internasional', 'fakultas' => 'Ekonomi / Sosial Politik', 'alasan' => 'Memaksimalkan keterampilan negosiasi, diplomasi, dan pengembangan tim organisasi.'],
                ],
                'professions' => [
                    ['profesi' => 'Human Resources / People & Culture Lead', 'deskripsi' => 'Membina talenta karyawan, rekrutmen, dan budaya kerja kolaboratif perusahaan.'],
                    ['profesi' => 'Public Relations / Diplomat / Mediator', 'deskripsi' => 'Membangun hubungan strategis antarinstansi dan menjembatani kesepahaman publik.'],
                    ['profesi' => 'Konselor Pendidikan / Psikolog Sosial', 'deskripsi' => 'Membantu penyelesaian permasalahan pribadi dan pemetaan karier klien.'],
                ],
                'key_skills' => ['Komunikasi Empatik & Asertif', 'Mediasi Konflik & Coaching', 'Kemandirian Manajemen Waktu Pribadi'],
                'alternative_path' => 'Jalur Kepemimpinan OSIS/Pramuka ke PTN, Ilmu Kesejahteraan Sosial, atau Sekolah Kedinasan Pemerintahan (IPDN).',
                'strengths' => ['Luwes berkomunikasi dengan beragam karakter orang.', 'Peka terhadap suasana hati dan kebutuhan kelompok.', 'Mampu mempersatukan kerja tim.'],
                'growth' => ['Membiasakan fokus belajar mandiri di saat harus mengerjakan tugas individu tanpa teman.', 'Menjaga keseimbangan jam istirahat dan organisasi.'],
            ],
            'gardner:INTRAPERSONAL' => [
                'label' => 'Kecerdasan Intrapersonal (Refleksi Diri & Kemandirian)',
                'short_role' => 'Unggul mengenal jati diri, menjaga integritas prinsip, memotivasi diri mandiri, dan mengelola emosi.',
                'summary_insight' => 'Kecerdasan intrapersonal memberi kematangan regulasi diri, visi jangka panjang yang jernih, dan ketangguhan karakter.',
                'talent_focus' => 'Refleksi mendalam, perumusan tujuan hidup, kemandirian riset/karya, dan regulasi stres.',
                'academic_readiness' => 'Disiplin belajar mandiri yang stabil tanpa harus terus-menerus diawasi.',
                'social_style' => 'Tenang, bijak sebelum berbicara, memilih lingkungan pertemanan yang sehat dan bermakna.',
                'leadership_style' => 'Kepemimpinan berbasis integritas moral, ketenangan krisis, dan kedalaman pemikiran strategis.',
                'creativity_style' => 'Penulisan reflektif, perencanaan konsep mendalam, dan karya orisinal berkarakter personal.',
                'study_strategy' => 'Siapkan ruang belajar yang tenang, buat jurnal target refleksi harian, dan hubungkan materi pelajaran dengan visi pribadi masa depan.',
                'growth_strategy' => 'Latih keterbukaan berbagi ide dalam forum kelompok agar wawasan berharga tidak tersimpan sendiri.',
                'competency_program' => 'Pelatihan Self-Leadership, Strategic Planning, & Penulisan Reflektif.',
                'talent_action' => 'Menulis esai pemikiran/jurnal ilmiah, riset mandiri, atau peran perencana strategis kegiatan.',
                'subjects' => ['Sosiologi / Antropologi', 'Bahasa Indonesia / Sastra', 'Sejarah', 'Informatika / Sains'],
                'ekskul' => ['Karya Ilmiah Remaja (KIR)', 'Rohani / Pengembangan Karakter', 'Catur / Literasi'],
                'career_fields' => ['Psikologi & Filsafat Etika', 'Riset Mandiri, Penulisan & Konsultasi Strategis', 'Teologi, Konseling & Analisis Kebijakan'],
                'majors' => [
                    ['jurusan' => 'Psikologi / Bimbingan Konseling', 'fakultas' => 'Psikologi / Pendidikan', 'alasan' => 'Memanfaatkan kedalaman pemahaman diri untuk mendalami dinamika kepribadian dan pengembangan mental.'],
                    ['jurusan' => 'Ilmu Ekonomi Pembangunan / Kebijakan Publik', 'fakultas' => 'Ekonomi / Ilmu Sosial', 'alasan' => 'Menyalurkan ketajaman berpikir analitis-reflektif terhadap dampak sosial jangka panjang.'],
                    ['jurusan' => 'Filsafat / Sastra / Riset Sains Terfokus', 'fakultas' => 'Ilmu Budaya / Sains', 'alasan' => 'Memberi ruang eksplorasi pemikiran kritis mendalam dan penulisan karya berbobot.'],
                ],
                'professions' => [
                    ['profesi' => 'Peneliti Kebijakan / Strategic Planner', 'deskripsi' => 'Merumuskan arah strategi jangka panjang dan kajian dampak program lembaga.'],
                    ['profesi' => 'Psikolog / Konselor / Penulis Reflektif', 'deskripsi' => 'Membantu individu menavigasi tujuan hidup dan kesehatan mental secara bijaksana.'],
                    ['profesi' => 'Independent Consultant / Analis', 'deskripsi' => 'Bekerja dengan otonomi tinggi menganalisis persoalan klien secara mendalam.'],
                ],
                'key_skills' => ['Regulasi Emosi & Resilience', 'Perencanaan Strategis Mandiri', 'Komunikasi Terbuka dalam Tim'],
                'alternative_path' => 'Riset akademik lanjutan, bidang konsultasi otonom, atau pengembangan karier spesialis independen.',
                'strengths' => ['Sangat mengenal kelebihan dan batasan diri sendiri.', 'Mandiri, teguh prinsip, dan stabil menghadapi tekanan.', 'Mampu merefleksikan evaluasi diri secara dewasa.'],
                'growth' => ['Berani mengekspresikan ide secara aktif di tengah diskusi besar.', 'Membangun jejaring kerja kolaboratif bersama teman sebaya.'],
            ],
            'gardner:NATURALIS' => [
                'label' => 'Kecerdasan Naturalis (Lingkungan Alam & Ekosistem)',
                'short_role' => 'Unggul mengamati pola alam, flora-fauna, pertanian berkelanjutan, perubahan cuaca, dan kelestarian bumi.',
                'summary_insight' => 'Kecerdasan naturalis mendorong ketajaman observasi klasifikasi alam, kepedulian ekologi, dan minat ilmu hayati-kebumian.',
                'talent_focus' => 'Observasi keanekaragaman hayati, konservasi lingkungan, bioteknologi pertanian, dan riset geologi-ekologi.',
                'academic_readiness' => 'Kuat dalam Biologi, Geografi, Kimia Lingkungan, dan proyek lapangan konservasi.',
                'social_style' => 'Peka pada kenyamanan lingkungan fisik sekitar dan berjiwa pelestari ekosistem.',
                'leadership_style' => 'Menggerakkan kesadaran lingkungan dan manajemen kegiatan alam terbuka secara bertanggung jawab.',
                'creativity_style' => 'Inovasi bioteknologi ramah lingkungan, pertanian organik, dan solusi daur ulang energi bersih.',
                'study_strategy' => 'Kaitkan materi pelajaran biologi/kimia/geografi dengan fenomena ekosistem nyata dan lakukan sesi belajar lapangan / taman sekolah.',
                'growth_strategy' => 'Lengkapi kecintaan alam dengan penguasaan literasi teknologi digital dan komputasi data lingkungan.',
                'competency_program' => 'Program Adiwiyata Sekolah, Riset Hayati/Bioteknologi, & Konservasi Lingkungan.',
                'talent_action' => 'Aktif pada Pecinta Alam, tim Adiwiyata/Green School, riset Biologi/Geografi, atau proyek urban farming.',
                'subjects' => ['Biologi', 'Geografi', 'Kimia', 'Matematika'],
                'ekskul' => ['Pecinta Alam / Mapala Remaja', 'Adiwiyata / Kelompok Lingkungan Hidup', 'KIR Sains Hayati'],
                'career_fields' => ['Ilmu Biologi, Ekologi & Kehutanan', 'Pertanian Modern, Agribisnis & Kedokteran Hewan', 'Teknik Lingkungan, Kelautan & Geologi'],
                'majors' => [
                    ['jurusan' => 'Teknik Lingkungan / Ilmu Lingkungan', 'fakultas' => 'Teknik Sipil & Lingkungan', 'alasan' => 'Menyalurkan kepedulian ekologis menjadi solusi pengelolaan air bersih, limbah, dan energi hijau.'],
                    ['jurusan' => 'Agroteknologi / Kehutanan / Biologi', 'fakultas' => 'Pertanian / Kehutanan / FMIPA', 'alasan' => 'Mengoptimalkan kejelian mengamati flora, budidaya hayati, dan konservasi sumber daya alam.'],
                    ['jurusan' => 'Kedokteran Hewan / Ilmu Kelautan & Geografi', 'fakultas' => 'Kedokteran Hewan / Perikanan & Ilmu Kebumian', 'alasan' => 'Menghubungkan empati fauna dan pemahaman ekosistem darat-laut secara ilmiah.'],
                ],
                'professions' => [
                    ['profesi' => 'Environmental Engineer / Konsultan ESG & Ekologi', 'deskripsi' => 'Merancang sistem kelestarian lingkungan dan audit keberlanjutan industri.'],
                    ['profesi' => 'Agronom / Peneliti Bioteknologi Hayati', 'deskripsi' => 'Mengembangkan pemuliaan tanaman, ketahanan pangan, dan inovasi pertanian cerdas.'],
                    ['profesi' => 'Dokter Hewan / Konservasionis Sumber Daya Alam', 'deskripsi' => 'Menjaga kesehatan satwa dan kelestarian kawasan hayati nasional.'],
                ],
                'key_skills' => ['Observasi & Klasifikasi Ilmiah', 'Analisis Dampak Lingkungan', 'Komputasi Data Geospasial / Hayati'],
                'alternative_path' => 'Politeknik Pertanian/Kehutanan Negeri, Kedinasan BMKG (Meteorologi & Klimatologi), atau riset konservasi hayati.',
                'strengths' => ['Peka mengamati detail makhluk hidup dan fenomena alam.', 'Peduli nyata terhadap kebersihan serta keberlanjutan lingkungan.', 'Menonjol di observasi lapangan.'],
                'growth' => ['Mengasah ketangkasan pengolahan perangkat lunak statistik/GIS.', 'Mempertahankan minat pada materi konseptual dalam ruangan.'],
            ],
        ];

        $lookupKey = "{$slug}:{$normDim}";
        if (isset($map[$lookupKey])) {
            return $map[$lookupKey];
        }

        // Coba cocokkan lintas instrumen jika nama dimensi sama (misal 'KINESTETIK' atau 'VISUAL_SPASIAL')
        foreach ($map as $key => $entry) {
            if (str_ends_with($key, ":{$normDim}")) {
                return $entry;
            }
        }

        $cleanLabel = $normDim !== '' ? ucwords(strtolower(str_replace('_', ' ', $normDim))) : 'Profil Umum Siswa';

        return [
            'label' => $cleanLabel,
            'short_role' => "Menunjukkan capaian menonjol pada aspek {$cleanLabel}.",
            'summary_insight' => "Dimensi {$cleanLabel} berkontribusi positif dalam membangun kebiasaan belajar dan orientasi pilihan aktivitas siswa.",
            'talent_focus' => "Kapasitas terfokus pada pengembangan kompetensi {$cleanLabel}.",
            'academic_readiness' => 'Mendukung kesiapan belajar ketika dikaitkan dengan metode praktik, diskusi, serta evaluasi bertahap.',
            'social_style' => 'Dapat berinteraksi adaptif baik secara mandiri maupun kelompok.',
            'leadership_style' => 'Berpotensi memimpin kelompok belajar sesuai bidang kekuatannya.',
            'creativity_style' => "Inovasi pemecahan masalah berbasis kekuatan {$cleanLabel}.",
            'study_strategy' => 'Susun target belajar mingguan tertulis, ringkas konsep inti, dan uji pemahaman lewat latihan soal bervariasi.',
            'growth_strategy' => 'Lakukan konseling individu bersama Guru BK untuk memperdalam profil minat-bakat spesifik.',
            'competency_program' => 'Bimbingan Peminatan Akademik & Karier POP-BK.',
            'talent_action' => 'Mengikuti ekstrakurikuler sekolah sesuai ketertarikan pribadi dan memantau perkembangan capaiannya.',
            'subjects' => ['Matematika', 'Bahasa Indonesia', 'Bahasa Inggris', 'Informatika'],
            'ekskul' => ['Karya Ilmiah Remaja (KIR)', 'OSIS / MPK', 'Pramuka'],
            'career_fields' => ['Sains Terapan & Teknologi', 'Manajemen & Sosial Humaniora', 'Pendidikan & Komunikasi'],
            'majors' => [
                ['jurusan' => 'Sistem Informasi / Informatika', 'fakultas' => 'Teknologi Informasi', 'alasan' => 'Mengasah pemikiran sistematis dan literasi digital lintas bidang.'],
                ['jurusan' => 'Manajemen / Ekonomi Pembangunan', 'fakultas' => 'Ekonomi & Bisnis', 'alasan' => 'Memberikan landasan organisasi dan pengambilan keputusan luas.'],
                ['jurusan' => 'Ilmu Komunikasi / Psikologi', 'fakultas' => 'Ilmu Sosial & Psikologi', 'alasan' => 'Mengembangkan pemahaman manusia dan kecakapan komunikasi profesional.'],
            ],
            'professions' => [
                ['profesi' => 'Analis Operasional & Sistem', 'deskripsi' => 'Mengkaji alur proses organisasi untuk meningkatkan efektivitas kerja.'],
                ['profesi' => 'Spesialis Komunikasi & Edukasi', 'deskripsi' => 'Menyampaikan materi informasi secara terstruktur kepada masyarakat.'],
                ['profesi' => 'Koordinator Program / Proyek', 'deskripsi' => 'Mengelola koordinasi tim agar target program berjalan tepat waktu.'],
            ],
            'key_skills' => ['Berpikir Kritis', 'Komunikasi Efektif', 'Manajemen Waktu Belajar'],
            'alternative_path' => 'Eksplorasi lanjutan melalui tes RIASEC & Gardner bila baru menyelesaikan satu jenis instrumen.',
            'strengths' => ["Ketekunan mengembangkan aspek {$cleanLabel}.", 'Kesiapan menerima umpan balik konstruktif.'],
            'growth' => ['Menentukan fokus prioritas studi lanjut lebih spesifik melalui bimbingan konseling.'],
        ];
    }

    /**
     * Grand Holistic 360 Synthesis berbasis bukti nyata (tidak pernah mengarang tes yang belum dikerjakan).
     *
     * @return array<string, mixed>
     */
    public function analyzeHolistic360(Student $student): array
    {
        $student->load(['schoolClass', 'psychologicalResults.test']);

        $vak = $student->psychologicalResults->filter(fn ($r): bool => $r->test?->slug === 'vak')->sortByDesc('taken_at')->first();
        $riasec = $student->psychologicalResults->filter(fn ($r): bool => $r->test?->slug === 'riasec')->sortByDesc('taken_at')->first();
        $gardner = $student->psychologicalResults->filter(fn ($r): bool => $r->test?->slug === 'gardner')->sortByDesc('taken_at')->first();

        $empirical = $this->collectStudentEmpiricalProfile($student);
        $att = $empirical['attendance'];
        $attendanceRate = $att['has_records'] && $att['rate'] !== null ? (float) $att['rate'] : null;

        $context = [
            'student_name' => $student->name,
            'student_nisn' => $student->nisn ?? '-',
            'student_class' => $student->schoolClass?->name ?? 'Belum Terpetakan',
            'student_grade_level' => $student->getNormalizedGrade() ?? '-',
            'student_gender' => $student->gender ?? '-',
            'vak_result' => $vak ? [
                'dominant' => $vak->dominant_dimension,
                'secondary' => $vak->secondary_dimension,
                'percentages' => $vak->dimension_scores['percentages'] ?? [],
                'raw' => $vak->dimension_scores['raw'] ?? [],
                'taken_at' => $vak->taken_at?->format('Y-m-d'),
            ] : null,
            'riasec_result' => $riasec ? [
                'holland_code' => $riasec->holland_code,
                'dominant' => $riasec->dominant_dimension,
                'secondary' => $riasec->secondary_dimension,
                'percentages' => $riasec->dimension_scores['percentages'] ?? [],
                'raw' => $riasec->dimension_scores['raw'] ?? [],
                'taken_at' => $riasec->taken_at?->format('Y-m-d'),
            ] : null,
            'gardner_result' => $gardner ? [
                'dominant' => $gardner->dominant_dimension,
                'secondary' => $gardner->secondary_dimension,
                'percentages' => $gardner->dimension_scores['percentages'] ?? [],
                'raw' => $gardner->dimension_scores['raw'] ?? [],
                'taken_at' => $gardner->taken_at?->format('Y-m-d'),
            ] : null,
            'completed_count' => ($vak ? 1 : 0) + ($riasec ? 1 : 0) + ($gardner ? 1 : 0),
            'violation_points' => (int) ($empirical['violations']['total_points'] ?? 0),
            'achievement_points' => (int) ($empirical['achievements']['total_points'] ?? 0),
            'attendance_rate' => $attendanceRate,
            'attendance_total' => (int) ($att['total'] ?? 0),
            'empirical' => $empirical,
        ];

        $apiKey = self::getGeminiApiKey();
        if (! empty($apiKey) && $context['completed_count'] > 0) {
            $prompt = $this->buildHolistic360Prompt($context);
            $aiResponse = $this->callGemini($prompt, $this->buildSystemInstruction());

            if ($aiResponse && ! empty($aiResponse['data']) && is_array($aiResponse['data'])) {
                $deterministic = $this->generateDeterministicHolisticReport($student, $vak, $riasec, $gardner, $context);
                $raw = $aiResponse['data'];

                $merged = array_merge($deterministic, [
                    'ringkasan_eksekutif' => ! empty($raw['ringkasan_eksekutif']) && is_string($raw['ringkasan_eksekutif'])
                        ? trim($raw['ringkasan_eksekutif'])
                        : $deterministic['ringkasan_eksekutif'],
                    'analisis_mendalam' => $this->mergeGroundedArray($deterministic['analisis_mendalam'], $raw['analisis_mendalam'] ?? []),
                    'profil_potensi' => $this->mergeGroundedArray($deterministic['profil_potensi'], $raw['profil_potensi'] ?? []),
                    'kekuatan_dan_area_pengembangan' => $this->mergeGroundedArray($deterministic['kekuatan_dan_area_pengembangan'], $raw['kekuatan_dan_area_pengembangan'] ?? []),
                    'rekomendasi_pendidikan' => $this->mergeGroundedArray($deterministic['rekomendasi_pendidikan'], $raw['rekomendasi_pendidikan'] ?? []),
                    'rekomendasi_perguruan_tinggi_dan_karir' => $this->mergeGroundedArray($deterministic['rekomendasi_perguruan_tinggi_dan_karir'], $raw['rekomendasi_perguruan_tinggi_dan_karir'] ?? []),
                    'rekomendasi_pengembangan_diri' => $this->mergeGroundedArray($deterministic['rekomendasi_pengembangan_diri'], $raw['rekomendasi_pengembangan_diri'] ?? []),
                    'rencana_tindak_lanjut' => $this->mergeGroundedArray($deterministic['rencana_tindak_lanjut'], $raw['rencana_tindak_lanjut'] ?? []),
                    'rekomendasi_pihak_sekolah' => $this->mergeGroundedArray($deterministic['rekomendasi_pihak_sekolah'], $raw['rekomendasi_pihak_sekolah'] ?? []),
                    'kesimpulan_akhir' => ! empty($raw['kesimpulan_akhir']) && is_string($raw['kesimpulan_akhir'])
                        ? trim($raw['kesimpulan_akhir'])
                        : $deterministic['kesimpulan_akhir'],
                    // Pastikan matriks skor dan rekam jejak selalu 100% dikunci dari data DB aktual
                    'hasil_penilaian_keseluruhan' => $deterministic['hasil_penilaian_keseluruhan'],
                    'rekam_jejak_sekolah' => $deterministic['rekam_jejak_sekolah'],
                    'prioritas_keputusan' => $deterministic['prioritas_keputusan'],
                ]);

                return [
                    'success' => true,
                    'provider' => 'Google Gemini AI Grounded ('.$aiResponse['model'].')',
                    'model' => $aiResponse['model'],
                    'is_online_ai' => true,
                    'report' => $merged,
                ];
            }
        }

        $fallback = $this->generateDeterministicHolisticReport($student, $vak, $riasec, $gardner, $context);

        return [
            'success' => true,
            'provider' => 'SIS-SMA1LE Grounded Holistic Engine (Lokal)',
            'model' => 'holistic-grounded-v3',
            'is_online_ai' => false,
            'report' => $fallback,
        ];
    }

    /**
     * Membangun laporan sintesis holistik deterministik berbasis bukti aktual yang BENAR-BENAR dikerjakan siswa.
     * Tidak pernah memalsukan nilai untuk instrumen VAK/RIASEC/Gardner yang belum diisi.
     *
     * @param  array<string, mixed>  $ctx
     * @return array<string, mixed>
     */
    protected function generateDeterministicHolisticReport(
        Student $student,
        ?BkPsychologicalTestResult $vak,
        ?BkPsychologicalTestResult $riasec,
        ?BkPsychologicalTestResult $gardner,
        array $ctx
    ): array {
        $studentName = $student->name;
        $studentClass = (string) ($ctx['student_class'] ?? '-');
        $completedCount = (int) ($ctx['completed_count'] ?? 0);
        $empirical = $ctx['empirical'] ?? $this->emptyEmpiricalProfile();

        // Ekstrak data aktual setiap instrumen hanya jika benar-benar ada
        $vakDom = $vak?->dominant_dimension;
        $vakSec = $vak?->secondary_dimension;
        $vakPct = $vakDom ? (float) (($vak->dimension_scores['percentages'] ?? [])[$vakDom] ?? 0) : null;
        $vakMeta = $vakDom ? $this->getDimensionKnowledge('vak', $vakDom) : null;

        $riasecDom = $riasec?->dominant_dimension;
        $riasecCode = $riasec?->holland_code;
        $riasecPct = $riasecDom ? (float) (($riasec->dimension_scores['percentages'] ?? [])[$riasecDom] ?? 0) : null;
        $riasecMeta = $riasecDom ? $this->getDimensionKnowledge('riasec', $riasecDom) : null;

        $gardnerDom = $gardner?->dominant_dimension;
        $gardnerPct = $gardnerDom ? (float) (($gardner->dimension_scores['percentages'] ?? [])[$gardnerDom] ?? 0) : null;
        $gardnerMeta = $gardnerDom ? $this->getDimensionKnowledge('gardner', $gardnerDom) : null;

        // Tentukan jangkar pengetahuan utama berdasarkan tes yang sudah ada (prioritas RIASEC > Gardner > VAK)
        $anchorMeta = $riasecMeta ?? $gardnerMeta ?? $vakMeta ?? $this->getDimensionKnowledge('general', 'GENERAL');

        // Susun kalimat jujur atas setiap instrumen
        $lines = [];
        $overall = [];

        if ($vak && $vakDom && $vakMeta) {
            $lines[] = "1. Gaya Belajar (VAK): Dominan {$vakMeta['label']} ({$vakPct}%)".($vakSec ? " dengan sekunder {$vakSec}" : '').". {$vakMeta['short_role']}";
            $overall[] = [
                'dimensi' => 'Gaya Belajar (VAK)',
                'nama_dimensi' => $vakMeta['label'],
                'skor' => (int) ($vak->total_score ?? array_sum($vak->dimension_scores['raw'] ?? [])),
                'persentase' => $vakPct,
                'kategori' => $this->classifyScoreCategory((float) $vakPct),
                'interpretasi' => $vakMeta['short_role'],
            ];
        } else {
            $lines[] = '1. Gaya Belajar (VAK): Belum dilaksanakan oleh peserta didik (belum ada skor tercatat).';
        }

        if ($riasec && $riasecDom && $riasecMeta) {
            $lines[] = "2. Minat Karier (Holland RIASEC): Dominan {$riasecMeta['label']} ({$riasecPct}%) dengan kode kombinasi [".($riasecCode ?: $riasecDom)."]. {$riasecMeta['short_role']}";
            $overall[] = [
                'dimensi' => 'Minat Karier (Holland RIASEC)',
                'nama_dimensi' => "{$riasecMeta['label']} [".($riasecCode ?: $riasecDom).']',
                'skor' => (int) ($riasec->total_score ?? array_sum($riasec->dimension_scores['raw'] ?? [])),
                'persentase' => $riasecPct,
                'kategori' => $this->classifyScoreCategory((float) $riasecPct),
                'interpretasi' => $riasecMeta['short_role'],
            ];
        } else {
            $lines[] = '2. Minat Karier (Holland RIASEC): Belum dilaksanakan oleh peserta didik (belum ada kode Holland tercatat).';
        }

        if ($gardner && $gardnerDom && $gardnerMeta) {
            $lines[] = "3. Kecerdasan Majemuk (Gardner): Dominan {$gardnerMeta['label']} ({$gardnerPct}%). {$gardnerMeta['short_role']}";
            $overall[] = [
                'dimensi' => 'Kecerdasan Majemuk (Gardner)',
                'nama_dimensi' => $gardnerMeta['label'],
                'skor' => (int) ($gardner->total_score ?? array_sum($gardner->dimension_scores['raw'] ?? [])),
                'persentase' => $gardnerPct,
                'kategori' => $this->classifyScoreCategory((float) $gardnerPct),
                'interpretasi' => $gardnerMeta['short_role'],
            ];
        } else {
            $lines[] = '3. Kecerdasan Majemuk (Gardner): Belum dilaksanakan oleh peserta didik (belum ada skor tercatat).';
        }

        if ($completedCount === 0) {
            $summary = "Laporan Terpadu 360° untuk peserta didik {$studentName} ({$studentClass}). Hingga saat ini belum ada instrumen psikotes (VAK, RIASEC, atau Kecerdasan Majemuk Gardner) yang diselesaikan oleh siswa, sehingga profil psikometrik belum terbentuk. Sistem tidak membuat atau memperkirakan skor tanpa jawaban riil siswa. Silakan arahkan ananda mengerjakan ketiga tes melalui menu Tes Psikotes BK.";
            $synergyNote = 'Menunggu minimal satu atau ketiga instrumen psikotes diselesaikan agar sintesis lintas dimensi dapat disusun berbasis fakta.';
        } else {
            $missingNote = $completedCount < 3
                ? ' Catatan: baru '.$completedCount.' dari 3 instrumen yang diselesaikan; silakan lengkapi tes tersisa agar pemetaan 360° semakin utuh.'
                : ' Ketiga pilar asesmen sudah lengkap terisi sehingga sintesis peminatan ini merepresentasikan modalitas belajar, minat vokasional, dan kekuatan kognitif aktual siswa.';

            $synergyNote = 'Benang merah profil didasarkan pada hasil faktual: '
                .implode(' + ', array_filter([
                    $vakMeta ? "Gaya Belajar {$vakDom} ({$vakPct}%)" : null,
                    $riasecMeta ? "Minat Karier {$riasecDom} [{$riasecCode}] ({$riasecPct}%)" : null,
                    $gardnerMeta ? "Kecerdasan {$gardnerDom} ({$gardnerPct}%)" : null,
                ]))
                .'. Fokus arah pembinaan selaras dengan klaster '.implode(', ', $anchorMeta['career_fields']).'.';

            $summary = "Laporan evaluasi psikometrik terpadu SMAN 1 Lengkong untuk peserta didik {$studentName} ({$studentClass}) berdasarkan {$completedCount}/3 instrumen asesmen BK yang telah diselesaikan.\n\n"
                ."RINGKASAN DATA PSIKOMETRIK AKTUAL:\n"
                .implode("\n", $lines)."\n\n"
                ."BENANG MERAH TERVERIFIKASI:\n"
                .$synergyNote.$missingNote;
        }

        $attendanceRate = $ctx['attendance_rate'];
        $violationPts = (int) ($ctx['violation_points'] ?? 0);
        $achievementPts = (int) ($ctx['achievement_points'] ?? 0);
        $attendanceTotal = (int) ($ctx['attendance_total'] ?? 0);

        $disciplineStatus = match (true) {
            $attendanceTotal === 0 => 'Belum Tercatat Presensi',
            $attendanceRate >= 90 && $violationPts === 0 => 'Sangat Baik',
            $attendanceRate >= 80 && $violationPts <= 25 => 'Baik',
            default => 'Perlu Pemantauan',
        };

        $priority = match (true) {
            $completedCount === 0 => [
                'level' => 'PRIORITAS_3',
                'label' => 'BELUM MELAKSANAKAN ASESMEN',
                'deskripsi' => "Peserta didik {$studentName} belum memiliki rekaman hasil tes psikotes VAK, RIASEC, maupun Gardner. Arahkan pengisian tes untuk memperoleh profil faktual.",
                'alasan' => '0 dari 3 instrumen asesmen selesai dikerjakan.',
            ],
            $completedCount < 3 => [
                'level' => 'PRIORITAS_2',
                'label' => 'PERLU MELENGKAPI INSTRUMEN 360°',
                'deskripsi' => "Baru {$completedCount} dari 3 instrumen asesmen yang diselesaikan oleh {$studentName}. Rekomendasi sementara disusun hanya dari instrumen yang sudah selesai pada bidang ".implode(' & ', array_slice($anchorMeta['career_fields'], 0, 2)).'.',
                'alasan' => "Menjaga akurasi dengan tidak menebak hasil instrumen yang belum dikerjakan ({$completedCount}/3 selesai).",
            ],
            default => [
                'level' => 'PRIORITAS_1',
                'label' => 'PEMBINAAN POTENSI TERPADU',
                'deskripsi' => "Profil 360° {$studentName} sudah lengkap (3/3 instrumen) dengan jangkar utama pada {$anchorMeta['label']}. Siap diarahkan menuju pemetaan jurusan SNBP/SNBT/Vokasi.",
                'alasan' => 'Seluruh instrumen VAK, RIASEC, dan Gardner telah selesai diukur secara empiris.',
            ],
        };

        // Gabungkan kekuatan nyata dari subtes yang sudah dikerjakan
        $strengths = [];
        if ($vakMeta) {
            $strengths[] = "Modalitas belajar {$vakDom} ({$vakPct}%): {$vakMeta['strengths'][0]}";
        }
        if ($riasecMeta) {
            $strengths[] = "Orientasi karier {$riasecDom} [{$riasecCode}] ({$riasecPct}%): {$riasecMeta['strengths'][0]}";
        }
        if ($gardnerMeta) {
            $strengths[] = "Kecerdasan dominan {$gardnerDom} ({$gardnerPct}%): {$gardnerMeta['strengths'][0]}";
        }
        if (! empty($empirical['academic']['has_scores'])) {
            $topSubj = collect($empirical['academic']['top_subjects'])->take(2)->map(fn (array $s): string => "{$s['subject']} ({$s['score']})")->implode(', ');
            $strengths[] = "Capaian nilai rapor aktual tertinggi pada {$topSubj} (rata-rata {$empirical['academic']['overall_average']}).";
        }
        if (empty($strengths)) {
            $strengths = ['Belum ada kekuatan spesifik yang terukur sebelum asesmen dikerjakan.'];
        }

        $growthAreas = [];
        foreach ([$riasecMeta, $gardnerMeta, $vakMeta] as $m) {
            if ($m && ! empty($m['growth'][0])) {
                $growthAreas[] = $m['growth'][0];
            }
        }
        if ($completedCount < 3) {
            $growthAreas[] = 'Menyelesaikan seluruh 3 instrumen psikotes BK (VAK, RIASEC, Gardner) untuk pemetaan karier yang komprehensif.';
        }
        if (empty($growthAreas)) {
            $growthAreas = ['Menyelesaikan tes VAK, RIASEC, dan Gardner di portal psikotes BK.'];
        }

        $ekskulList = ! empty($empirical['extracurriculars'])
            ? array_values(array_unique(array_merge($empirical['extracurriculars'], $anchorMeta['ekskul'])))
            : $anchorMeta['ekskul'];

        return [
            'ringkasan_eksekutif' => $summary,
            'hasil_penilaian_keseluruhan' => $overall,
            'rekam_jejak_sekolah' => [
                'attendance_rate' => $attendanceRate,
                'attendance_total' => $attendanceTotal,
                'violation_points' => $violationPts,
                'achievement_points' => $achievementPts,
                'kategori' => $disciplineStatus,
                'top_subjects' => $empirical['academic']['top_subjects'] ?? [],
                'extracurriculars' => $empirical['extracurriculars'] ?? [],
                'keterangan' => 'Disinkronkan otomatis dari database presensi, nilai rapor Kurnas, prestasi, ekstrakurikuler, dan tata tertib SIS-SMA1LE (bukan dikarang).',
            ],
            'prioritas_keputusan' => $priority,
            'analisis_mendalam' => [
                'gambaran_umum' => $synergyNote,
                'dinamika_dominansi' => $completedCount > 0
                    ? "Analisis merangkum {$completedCount} tes yang benar-benar diselesaikan oleh {$studentName}. Fokus belajar diarahkan melalui ".($vakMeta ? $vakMeta['study_strategy'] : $anchorMeta['study_strategy'])
                    : 'Belum tersedia dinamika dominansi karena belum ada hasil tes psikotes.',
                'area_distraksi_atau_pertumbuhan' => implode(' ', array_slice($growthAreas, 0, 2)),
            ],
            'profil_potensi' => [
                'potensi_intelektual' => $anchorMeta['academic_readiness'],
                'potensi_bakat' => $anchorMeta['talent_focus'],
                'potensi_akademik' => $anchorMeta['academic_readiness'],
                'potensi_sosial' => $anchorMeta['social_style'],
                'potensi_kepemimpinan' => $anchorMeta['leadership_style'],
                'potensi_kreativitas' => $anchorMeta['creativity_style'],
                'pengembangan_karier' => 'Fokus bidang aktual: '.implode(', ', $anchorMeta['career_fields']).'.',
            ],
            'kekuatan_dan_area_pengembangan' => [
                'kekuatan_utama' => $strengths,
                'kekuatan_pendukung' => ! empty($empirical['achievements']['items'])
                    ? $empirical['achievements']['items']
                    : ['Kesiapan dibina dalam layanan konseling individu BK SMA Negeri 1 Lengkong.'],
                'area_pengembangan' => $growthAreas,
                'potensi_eksplorasi' => ['Kegiatan penunjang relevan: '.implode(', ', array_slice($ekskulList, 0, 3)).'.'],
                'hal_perlu_observasi' => ['Sinkronisasi hasil minat bakat dengan capaian nilai rapor dan aspirasi orang tua.'],
            ],
            'rekomendasi_pendidikan' => [
                'mata_pelajaran_relevan' => $anchorMeta['subjects'],
                'bidang_studi_potensial' => $anchorMeta['career_fields'],
                'ekstrakurikuler_relevan' => array_slice($ekskulList, 0, 4),
                'strategi_belajar_efektif' => $vakMeta ? $vakMeta['study_strategy'] : $anchorMeta['study_strategy'],
                'program_kompetensi' => $anchorMeta['competency_program'],
            ],
            'rekomendasi_perguruan_tinggi_dan_karir' => [
                'alternatif_bidang' => $anchorMeta['career_fields'],
                'program_studi' => $anchorMeta['majors'],
                'profesi_rekomendasi' => $anchorMeta['professions'],
                'kompetensi_kunci_disiapkan' => $anchorMeta['key_skills'],
                'opsi_alternatif' => $anchorMeta['alternative_path'],
            ],
            'rekomendasi_pengembangan_diri' => [
                'karakter' => 'Menjaga kejujuran akademik, tanggung jawab, dan kedisiplinan harian.',
                'bakat_dan_minat' => $anchorMeta['talent_action'],
                'keterampilan_sosial' => 'Membangun komunikasi asertif dalam kelompok belajar.',
                'kepercayaan_diri' => 'Mengenali profil unik pribadi berbasis capaian nyata.',
            ],
            'rencana_tindak_lanjut' => [
                'jangka_pendek_1_bulan' => [
                    [
                        'target' => $completedCount < 3 ? 'Penuntasan Asesmen 360° & Konseling Awal' : 'Konfirmasi Rencana Studi Lanjut',
                        'aktivitas' => $completedCount < 3
                            ? 'Lengkapi subtes psikotes yang belum dikerjakan lalu laksanakan sesi bedah profil bersama Guru BK.'
                            : "Sesi konseling individual untuk memantapkan pilihan jurusan pada bidang {$anchorMeta['career_fields'][0]}.",
                        'pic' => 'Guru BK & Siswa',
                        'indikator' => 'Seluruh tes selesai dan rencana studi dicatat di portofolio BK.',
                        'evaluasi' => 'Log layanan BK bulan berjalan.',
                    ],
                ],
                'jangka_menengah_3_bulan' => [
                    [
                        'target' => 'Penyelarasan Mapel Pendukung & Ekstrakurikuler',
                        'aktivitas' => 'Mengikuti kegiatan pembinaan bakat relevan serta konsultasi peminatan Mapel Pilihan Fase F / UTBK-SNBT.',
                        'pic' => 'Wali Kelas & Guru BK',
                        'indikator' => 'Siswa menyusun target nilai rapor dan portofolio yang selaras.',
                        'evaluasi' => 'Review triwulanan Wali Kelas & Guru BK.',
                    ],
                ],
                'jangka_panjang_6_bulan' => [
                    [
                        'target' => 'Kesiapan Seleksi PTN / Vokasi / Karier',
                        'aktivitas' => 'Evaluasi menyeluruh nilai rapor semester berjalan bersama orang tua dan penyiapan berkas seleksi SNBP/SNBT.',
                        'pic' => 'Wali Kelas, Guru BK & Orang Tua',
                        'indikator' => 'Peningkatan kesiapan akademik dan kejelasan jalur studi lanjut.',
                        'evaluasi' => 'Rapor semesteran & berita acara konsultasi karier.',
                    ],
                ],
            ],
            'rekomendasi_pihak_sekolah' => [
                'guru_bk' => $completedCount < 3
                    ? "Fasilitasi {$studentName} menuntaskan instrumen psikotes tersisa agar analisis holistik lengkap tanpa asumsi."
                    : "Bimbing {$studentName} dalam pematangan keputusan jurusan ke klaster ".implode(' / ', array_slice($anchorMeta['career_fields'], 0, 2)).'.',
                'wali_kelas' => 'Dampingi kedisiplinan harian dan penyaluran peran kelas yang selaras dengan gaya belajar siswa.',
                'guru_mata_pelajaran' => 'Terapkan diferensiasi asesmen pembelajaran agar potensi '.($gardnerMeta['label'] ?? $anchorMeta['label']).' berkembang optimal.',
                'orang_tua' => 'Berikan dukungan penuh dan dialog konstruktif tentang pilihan studi serta karier masa depan sesuai minat nyata ananda.',
                'kesiswaan' => 'Salurkan kegiatan siswa melalui ekstrakurikuler '.implode(', ', array_slice($ekskulList, 0, 2)).'.',
            ],
            'kesimpulan_akhir' => $completedCount > 0
                ? "Berdasarkan {$completedCount} dari 3 instrumen psikotes terverifikasi yang telah dikerjakan oleh {$studentName} ({$studentClass}), kecenderungan utama mengarah pada {$anchorMeta['label']}. Dengan penyelarasan mapel pendukung dan bimbingan BK berkala, ananda memiliki landasan faktual yang jelas untuk menapaki studi lanjut dan karier masa depan."
                : "Peserta didik {$studentName} ({$studentClass}) belum memiliki data asesmen psikotes yang terekam. Silakan lengkapi tes VAK, RIASEC, dan Gardner terlebih dahulu sebelum menetapkan kesimpulan peminatan karier.",
        ];
    }

    /**
     * Susun Prompt Khusus untuk Grand Holistic 360 Asesmen yang ketat terhadap fakta empiris.
     *
     * @param  array<string, mixed>  $ctx
     */
    protected function buildHolistic360Prompt(array $ctx): string
    {
        $vakInfo = $ctx['vak_result']
            ? "SUDAH DIKERJAKAN ({$ctx['vak_result']['taken_at']}): Dominan {$ctx['vak_result']['dominant']}, Sekunder {$ctx['vak_result']['secondary']} | Skor (%): ".json_encode($ctx['vak_result']['percentages'], JSON_UNESCAPED_UNICODE)
            : 'BELUM_DIKERJAKAN (JANGAN MENGARANG SKOR ATAU HASIL VAK)';

        $riasecInfo = $ctx['riasec_result']
            ? "SUDAH DIKERJAKAN ({$ctx['riasec_result']['taken_at']}): Kode {$ctx['riasec_result']['holland_code']}, Dominan {$ctx['riasec_result']['dominant']} | Skor (%): ".json_encode($ctx['riasec_result']['percentages'], JSON_UNESCAPED_UNICODE)
            : 'BELUM_DIKERJAKAN (JANGAN MENGARANG KODE HOLLAND ATAU SKOR RIASEC)';

        $gardnerInfo = $ctx['gardner_result']
            ? "SUDAH DIKERJAKAN ({$ctx['gardner_result']['taken_at']}): Dominan {$ctx['gardner_result']['dominant']} | Skor (%): ".json_encode($ctx['gardner_result']['percentages'], JSON_UNESCAPED_UNICODE)
            : 'BELUM_DIKERJAKAN (JANGAN MENGARANG KECERDASAN ATAU SKOR GARDNER)';

        $attText = $ctx['attendance_total'] > 0 && $ctx['attendance_rate'] !== null
            ? "{$ctx['attendance_rate']}% ({$ctx['attendance_total']} catatan presensi)"
            : 'BELUM_TERCATAT_DI_DATABASE';

        $empiricalJson = json_encode($ctx['empirical'], JSON_UNESCAPED_UNICODE);

        return <<<PROMPT
# SINTESIS ASESMEN HOLISTIK 360° SISWA SMA (GROUNDED EMPIRICAL)

## DATA INTEGRASI AKTUAL SISWA ({$ctx['completed_count']}/3 TES SELESAI):
- Nama: {$ctx['student_name']} (NISN: {$ctx['student_nisn']}, Kelas: {$ctx['student_class']}, Tingkat: {$ctx['student_grade_level']})
- 1. VAK (Gaya Belajar): {$vakInfo}
- 2. RIASEC (Minat Karier): {$riasecInfo}
- 3. Gardner (Kecerdasan Majemuk): {$gardnerInfo}
- Presensi Sekolah Aktual: {$attText} | Poin Pelanggaran: {$ctx['violation_points']} | Poin Prestasi: {$ctx['achievement_points']}
- Data Akademik, Prestasi & Ekstrakurikuler Aktual (Database): {$empiricalJson}

## ATURAN KERAS ANTI-HALUSINASI:
1. HANYA bahas tes yang berstatus SUDAH DIKERJAKAN di atas. Jika ada instrumen berstatus BELUM_DIKERJAKAN, tuliskan jujur belum dikerjakan dan JANGAN mengarang persentase maupun dominansi untuk instrumen tersebut.
2. Padukan hanya fakta yang ada antara cara serap belajar (VAK), orientasi karier (RIASEC), alat kognitif (Gardner), serta nilai rapor/ekskul aktual bila terisi.
3. Berikan rekomendasi 3-4 program studi PTN/PTS (SNBP/SNBT/Vokasi) beserta mapel pendukung Kurikulum Nasional yang logis dan akurat untuk siswa ini.
4. Hasilkan STRICT JSON valid (ringkasan_eksekutif, analisis_mendalam, profil_potensi, kekuatan_dan_area_pengembangan, rekomendasi_pendidikan, rekomendasi_perguruan_tinggi_dan_karir, rekomendasi_pengembangan_diri, rencana_tindak_lanjut, rekomendasi_pihak_sekolah, kesimpulan_akhir string).
PROMPT;
    }
}
