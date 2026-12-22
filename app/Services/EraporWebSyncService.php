<?php

namespace App\Services;

use App\Models\CourseClass;
use App\Models\Extracurricular;
use App\Models\KurnasCocurricularProject;
use App\Models\KurnasCocurricularScore;
use App\Models\KurnasCourseScore;
use App\Models\KurnasExtracurricularScore;
use App\Models\KurnasHomeroomRecord;
use App\Models\KurnasLearningGoal;
use App\Models\KurnasSetting;
use App\Models\KurnasSubjectGroup;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Support\PurePhpZip;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class EraporWebSyncService
{
    /**
     * Uji koneksi & autentikasi ke web e-Rapor SMA tujuan (mengambil daftar semester tersedia dan info sekolah).
     *
     * @return array{
     *   ok: bool,
     *   message: string,
     *   school_name?: string,
     *   selected_semester?: string,
     *   semesters?: array<string, string>,
     *   erapor_version?: string
     * }
     */
    public function testConnection(KurnasSetting $setting): array
    {
        $baseUrl = $setting->resolvedEraporWebUrl();
        $username = $setting->resolvedEraporWebUsername();
        $password = $setting->getDecryptedEraporWebPassword();
        $semester = $setting->resolvedEraporWebSemester();
        $beban = trim((string) ($setting->erapor_web_beban ?: 'SP'));

        if ($password === '') {
            return [
                'ok' => false,
                'message' => 'Kata sandi web e-Rapor belum diatur. Silakan isi password pada pengaturan sinkronisasi.',
            ];
        }

        try {
            $session = $this->authenticateSession($baseUrl, $username, $password, $semester, $beban);

            return [
                'ok' => true,
                'message' => 'Koneksi & autentikasi ke '.$baseUrl.' berhasil.',
                'school_name' => $session['school_name'],
                'selected_semester' => $session['semester'],
                'semesters' => $session['semesters'],
                'erapor_version' => $session['version'] ?? 'legacy',
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Tarik semua nilai mapel & deskripsi, kokurikuler/P5, ekstrakurikuler, dan catatan wali kelas
     * dari web e-Rapor SMA ke tabel Rapor Kurnas tanpa menimpa Master Data SIS-SMA1LE.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function syncFromWeb(KurnasSetting $setting, array $options = []): array
    {
        @set_time_limit(300);
        @ini_set('max_execution_time', '300');

        $baseUrl = $setting->resolvedEraporWebUrl();
        $username = $setting->resolvedEraporWebUsername();
        $password = $setting->getDecryptedEraporWebPassword();
        $remoteSemester = trim((string) ($options['remote_semester'] ?? $setting->resolvedEraporWebSemester()));
        $beban = trim((string) ($setting->erapor_web_beban ?: 'SP'));

        if ($password === '') {
            throw new RuntimeException('Password akun sinkronisasi web e-Rapor belum diisi.');
        }

        $syncScores = (bool) ($options['sync_scores'] ?? true);
        $syncCocurricular = (bool) ($options['sync_cocurricular'] ?? true);
        $syncExtracurriculars = (bool) ($options['sync_extracurriculars'] ?? true);
        $syncHomeroom = (bool) ($options['sync_homeroom'] ?? true);
        $syncStudentNames = (bool) ($options['sync_student_names'] ?? true);
        $syncLearningGoals = (bool) ($options['sync_learning_goals'] ?? true);
        $schoolClassId = ! empty($options['school_class_id']) ? (int) $options['school_class_id'] : null;

        $targetYearId = (int) ($options['target_academic_year_id'] ?? $setting->academic_year_id);
        $targetSemester = (string) ($options['target_semester'] ?? $setting->semester);

        $session = $this->authenticateSession($baseUrl, $username, $password, $remoteSemester, $beban);
        $tables = $this->downloadAndExtractFbrTables(
            $baseUrl,
            $session['cookies'],
            $session['semester'],
            $session['semesters'][$session['semester']] ?? $session['semester'],
            $session['version'] ?? 'legacy',
            $schoolClassId,
            [
                'sync_scores' => $syncScores,
                'sync_cocurricular' => $syncCocurricular,
                'sync_extracurriculars' => $syncExtracurriculars,
                'sync_homeroom' => $syncHomeroom,
                'sync_learning_goals' => $syncLearningGoals,
            ]
        );

        $summary = [
            'remote_url' => $baseUrl,
            'remote_semester' => $session['semester'],
            'erapor_version' => $session['version'] ?? 'legacy',
            'school_name' => $session['school_name'],
            'matched_students' => 0,
            'unmatched_students' => 0,
            'student_names_updated' => 0,
            'settings_updated' => false,
            'subject_groups_updated' => 0,
            'learning_goals_synced' => 0,
            'scores_synced' => 0,
            'descriptions_synced' => 0,
            'cocurricular_projects_synced' => 0,
            'cocurricular_scores_synced' => 0,
            'extracurriculars_synced' => 0,
            'homeroom_synced' => 0,
            'unmatched_subjects' => [],
            'unmatched_extracurriculars' => [],
        ];

        $studentLookup = $this->buildMasterStudentLookup($schoolClassId);
        $remoteStudentMap = $this->mapRemoteStudentsToLocal($tables['tabel_siswa'] ?? [], $studentLookup);
        $summary['matched_students'] = count($remoteStudentMap['matched']);
        $summary['unmatched_students'] = $remoteStudentMap['unmatched_count'];

        $localStudentsById = Student::with(['user', 'schoolClass'])
            ->whereIn('id', array_values($remoteStudentMap['matched']))
            ->get()
            ->keyBy('id');

        DB::transaction(function () use (
            $tables,
            $remoteStudentMap,
            $localStudentsById,
            $setting,
            $targetYearId,
            $targetSemester,
            $syncScores,
            $syncCocurricular,
            $syncExtracurriculars,
            $syncHomeroom,
            $syncStudentNames,
            $syncLearningGoals,
            &$summary
        ): void {
            if (! empty($tables['_meta']) && is_array($tables['_meta'])) {
                $this->applyRemoteSettingsMetadata($setting, $tables['_meta'], $summary);
            }

            if (! empty($tables['_subject_mappings']) && is_array($tables['_subject_mappings'])) {
                $this->syncSubjectGroupsFromTables($tables['_subject_mappings'], $summary);
            }

            if ($syncStudentNames) {
                $this->alignMatchedStudentNames(
                    $tables['tabel_siswa'] ?? [],
                    $remoteStudentMap['matched'],
                    $localStudentsById,
                    $summary
                );
            }

            if ($syncLearningGoals) {
                $this->syncLearningGoalsFromTables(
                    $tables,
                    $targetSemester,
                    $summary
                );
            }

            if ($syncScores) {
                $this->importSubjectScoresAndDescriptions(
                    $tables,
                    $remoteStudentMap['matched'],
                    $localStudentsById,
                    $targetYearId,
                    $targetSemester,
                    $summary
                );
            }

            if ($syncCocurricular) {
                $this->importCocurricularData(
                    $tables,
                    $remoteStudentMap['matched'],
                    $localStudentsById,
                    $setting,
                    $targetYearId,
                    $targetSemester,
                    $summary
                );
            }

            if ($syncExtracurriculars) {
                $this->importExtracurricularScores(
                    $tables,
                    $remoteStudentMap['matched'],
                    $localStudentsById,
                    $targetYearId,
                    $targetSemester,
                    $summary
                );
            }

            if ($syncHomeroom) {
                $this->importHomeroomRecords(
                    $tables,
                    $remoteStudentMap['matched'],
                    $localStudentsById,
                    $targetYearId,
                    $targetSemester,
                    $summary
                );
            }
        });

        $setting->update([
            'erapor_web_last_synced_at' => now(),
            'erapor_web_last_summary' => $summary,
        ]);

        return $summary;
    }

    /**
     * Tahap 1 Sinkronisasi Bertahap (Anti-504 Timeout):
     * Autentikasi 1 kali, sinkron data global (siswa, sekolah, tanggal rapor, mapel, kokurikuler),
     * serta mengembalikan daftar kelas aktif e-Rapor untuk diproses per batch kelas.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function prepareChunkedWebSync(KurnasSetting $setting, array $options = []): array
    {
        @set_time_limit(180);

        $baseUrl = $setting->resolvedEraporWebUrl();
        $username = trim((string) ($setting->erapor_web_username ?: 'administrator'));
        $password = $setting->getDecryptedEraporWebPassword();
        $remoteSemester = trim((string) ($options['remote_semester'] ?? $setting->resolvedEraporWebSemester()));
        $beban = trim((string) ($setting->erapor_web_beban ?: 'SP'));

        if ($baseUrl === '') {
            throw new RuntimeException('URL Web e-Rapor belum dikonfigurasi.');
        }

        if ($password === '') {
            throw new RuntimeException('Password akun sinkronisasi web e-Rapor belum diisi.');
        }

        $syncScores = (bool) ($options['sync_scores'] ?? true);
        $syncCocurricular = (bool) ($options['sync_cocurricular'] ?? true);
        $syncExtracurriculars = (bool) ($options['sync_extracurriculars'] ?? true);
        $syncHomeroom = (bool) ($options['sync_homeroom'] ?? true);
        $syncStudentNames = (bool) ($options['sync_student_names'] ?? true);
        $syncLearningGoals = (bool) ($options['sync_learning_goals'] ?? true);
        $schoolClassId = ! empty($options['school_class_id']) ? (int) $options['school_class_id'] : null;

        $targetYearId = (int) ($options['target_academic_year_id'] ?? $setting->academic_year_id);
        $targetSemester = (string) ($options['target_semester'] ?? $setting->semester);

        $session = $this->authenticateSession($baseUrl, $username, $password, $remoteSemester, $beban);
        $eraporVersion = $session['version'] ?? 'legacy';
        $cookies = $session['cookies'];
        $activeRemoteSemester = $session['semester'];

        // Jika bukan e-Rapor v2025.1, periksa apakah menggunakan arsip .fbr tunggal (legacy)
        if ($eraporVersion !== '2025.1') {
            $prefillResp = $this->requestWithCookies('POST', "{$baseUrl}/backup_file/backup_prefill", $cookies, [
                'semester' => $activeRemoteSemester,
                'nm_semester' => $session['semesters'][$activeRemoteSemester] ?? $activeRemoteSemester,
            ], ['X-Requested-With' => 'XMLHttpRequest']);
            $this->mergeCookies($cookies, $prefillResp);

            if ($prefillResp->status() !== 404) {
                $summary = $this->syncFromWeb($setting, $options);

                return [
                    'ok' => true,
                    'mode' => 'completed',
                    'summary' => $summary,
                    'classes' => [],
                ];
            }
        }

        $mapelCatalog = $this->fetchV2025MapelCatalog($baseUrl, $cookies);
        $legerPage = $this->requestWithCookies('GET', "{$baseUrl}/leger_kelas", $cookies);
        $this->mergeCookies($cookies, $legerPage);

        if (! $legerPage->successful()) {
            throw new RuntimeException('Halaman Leger Nilai (/leger_kelas) pada e-Rapor v2025.1 tidak dapat diakses.');
        }

        $kelasOptions = $this->parseSelectOptions($legerPage->body(), 'kelas');
        if (empty($kelasOptions)) {
            throw new RuntimeException('Daftar kelas Leger pada web e-Rapor v2025.1 kosong atau tidak ditemukan.');
        }

        if ($schoolClassId !== null) {
            $localClass = SchoolClass::find($schoolClassId);
            if ($localClass) {
                $targetNorm = $this->normName($localClass->name);
                $filtered = array_filter(
                    $kelasOptions,
                    fn (string $label): bool => $this->normName($label) === $targetNorm
                );
                if (! empty($filtered)) {
                    $kelasOptions = $filtered;
                }
            }
        }

        $globalTables = [
            'tabel_siswa' => [],
            'kegiatan_kokurikuler' => [],
            '_meta' => [],
            '_subject_mappings' => [],
        ];
        $seenStudents = [];

        $this->fetchV2025StudentsIntoTables($baseUrl, $cookies, $globalTables, $seenStudents);
        $this->fetchV2025SchoolAndReportMeta($baseUrl, $cookies, $activeRemoteSemester, $globalTables);
        $this->fetchV2025SubjectMapping($baseUrl, $cookies, $globalTables);
        if ($syncCocurricular) {
            $this->fetchV2025CocurricularSetup($baseUrl, $cookies, $globalTables);
        }

        $statusReachable = false;
        $activeScoreClasses = $this->fetchV2025ActiveClassesStatus(
            $baseUrl,
            $cookies,
            $kelasOptions,
            $activeRemoteSemester,
            $statusReachable
        );

        $needsAllClasses = $syncHomeroom || $syncExtracurriculars || $syncCocurricular;
        $targetQueueMap = $needsAllClasses
            ? $kelasOptions
            : ((! empty($statusReachable) && ! empty($activeScoreClasses))
                ? $activeScoreClasses
                : (! empty($statusReachable) ? [] : $kelasOptions));

        $summary = [
            'remote_url' => $baseUrl,
            'remote_semester' => $activeRemoteSemester,
            'erapor_version' => '2025.1',
            'school_name' => $session['school_name'],
            'matched_students' => 0,
            'unmatched_students' => 0,
            'student_names_updated' => 0,
            'settings_updated' => false,
            'subject_groups_updated' => 0,
            'learning_goals_synced' => 0,
            'scores_synced' => 0,
            'descriptions_synced' => 0,
            'cocurricular_projects_synced' => 0,
            'cocurricular_scores_synced' => 0,
            'extracurriculars_synced' => 0,
            'homeroom_synced' => 0,
            'unmatched_subjects' => [],
            'unmatched_extracurriculars' => [],
        ];

        $studentLookup = $this->buildMasterStudentLookup($schoolClassId);
        $matchedStudentsAll = [];
        if (! empty($globalTables['tabel_siswa'])) {
            $remoteStudentMap = $this->mapRemoteStudentsToLocal($globalTables['tabel_siswa'], $studentLookup);
            $summary['matched_students'] = count($remoteStudentMap['matched']);
            $summary['unmatched_students'] = $remoteStudentMap['unmatched_count'];
            $matchedStudentsAll = $remoteStudentMap['matched'];
        }

        $localStudentsById = ! empty($matchedStudentsAll)
            ? Student::with('user')->whereIn('id', array_values($matchedStudentsAll))->get()->keyBy('id')
            : collect();

        DB::transaction(function () use (
            $globalTables,
            $matchedStudentsAll,
            $localStudentsById,
            $setting,
            $targetYearId,
            $targetSemester,
            $syncCocurricular,
            $syncStudentNames,
            &$summary
        ): void {
            if (! empty($globalTables['_meta'])) {
                $this->applyRemoteSettingsMetadata($setting, $globalTables['_meta'], $summary);
            }
            if (! empty($globalTables['_subject_mappings'])) {
                $this->syncSubjectGroupsFromTables($globalTables['_subject_mappings'], $summary);
            }
            if ($syncStudentNames && ! empty($matchedStudentsAll)) {
                $this->alignMatchedStudentNames($globalTables['tabel_siswa'], $matchedStudentsAll, $localStudentsById, $summary);
            }
            if ($syncCocurricular) {
                $this->importCocurricularData(
                    $globalTables,
                    $matchedStudentsAll,
                    $localStudentsById,
                    $setting,
                    $targetYearId,
                    $targetSemester,
                    $summary
                );
            }
        });

        $syncToken = bin2hex(random_bytes(16));
        Cache::put("erapor_sync:{$syncToken}", [
            'base_url' => $baseUrl,
            'cookies' => $cookies,
            'remote_semester' => $activeRemoteSemester,
            'target_year_id' => $targetYearId,
            'target_semester' => $targetSemester,
            'school_class_id' => $schoolClassId,
            'mapel_catalog' => $mapelCatalog,
            'kelas_options' => $kelasOptions,
            'status_penilaian_ok' => $statusReachable,
            'seen_students' => $seenStudents,
            'seen_matched_student_ids' => array_fill_keys(array_values($matchedStudentsAll), true),
            'clauses_by_grade_subject' => [],
            'touched_goal_ids' => [],
            'summary' => $summary,
            'options' => [
                'sync_scores' => $syncScores,
                'sync_cocurricular' => $syncCocurricular,
                'sync_extracurriculars' => $syncExtracurriculars,
                'sync_homeroom' => $syncHomeroom,
                'sync_student_names' => $syncStudentNames,
                'sync_learning_goals' => $syncLearningGoals,
            ],
        ], now()->addMinutes(30));

        $queueList = [];
        foreach ($targetQueueMap as $uuid => $name) {
            $queueList[] = ['uuid' => (string) $uuid, 'name' => (string) $name];
        }

        return [
            'ok' => true,
            'mode' => 'chunked',
            'sync_token' => $syncToken,
            'remote_url' => $baseUrl,
            'remote_semester' => $activeRemoteSemester,
            'school_name' => $session['school_name'],
            'classes' => $queueList,
            'summary' => $summary,
        ];
    }

    /**
     * Tahap 2 Sinkronisasi Bertahap:
     * Proses 1 atau beberapa kelas sekaligus agar setiap permintaan selesai cepat (< 5 detik).
     *
     * @param  array<int, string>  $kelasUuids
     * @return array<string, mixed>
     */
    public function processChunkedWebSyncBatch(KurnasSetting $setting, string $syncToken, array $kelasUuids): array
    {
        @set_time_limit(120);

        $state = Cache::get("erapor_sync:{$syncToken}");
        if (! is_array($state)) {
            throw new RuntimeException('Sesi sinkronisasi bertahap sudah kedaluwarsa. Silakan mulai ulang sinkronisasi.');
        }

        $baseUrl = (string) $state['base_url'];
        $cookies = (array) $state['cookies'];
        $remoteSemester = (string) $state['remote_semester'];
        $targetYearId = (int) $state['target_year_id'];
        $targetSemester = (string) $state['target_semester'];
        $schoolClassId = $state['school_class_id'] !== null ? (int) $state['school_class_id'] : null;
        $mapelCatalog = (array) $state['mapel_catalog'];
        $kelasOptions = (array) $state['kelas_options'];
        $seenStudents = (array) $state['seen_students'];
        $clausesByGradeSubject = (array) $state['clauses_by_grade_subject'];
        $touchedGoalIds = (array) $state['touched_goal_ids'];
        $seenMatchedIds = (array) ($state['seen_matched_student_ids'] ?? []);
        $summary = (array) $state['summary'];
        $opts = (array) $state['options'];

        $batchClasses = [];
        foreach ($kelasUuids as $uuid) {
            $u = trim((string) $uuid);
            if ($u !== '' && isset($kelasOptions[$u])) {
                $batchClasses[$u] = (string) $kelasOptions[$u];
            }
        }

        if (empty($batchClasses)) {
            return ['ok' => true, 'summary' => $summary, 'processed_classes' => []];
        }

        $tables = [
            'tabel_siswa' => [],
            'tabel_mapel' => [],
            'tabel_nilaiakhir' => [],
            'tabel_deskripsi' => [],
            'tabel_tp' => [],
            'tabel_kehadiran' => [],
            'tabel_cat_wali' => [],
            'tabel_kenaikan' => [],
            'tabel_kelas_ekskul' => [],
            'tabel_nilai_ekstra' => [],
            'kegiatan_kokurikuler' => [],
            'tabel_pdf_kokurikuler' => [],
            '_pdf_ekskul_pd_ids' => [],
            '_pdf_koku_checked_pd_ids' => [],
            '_status_penilaian_ok' => (bool) ($state['status_penilaian_ok'] ?? false),
            '_authoritative_score_sync' => ! empty($opts['sync_scores']),
        ];
        $registeredMapels = [];

        if (! empty($opts['sync_scores']) || ! empty($opts['sync_homeroom'])) {
            $this->fetchV2025LegerXlsxBatch(
                $baseUrl,
                $cookies,
                $batchClasses,
                $mapelCatalog,
                $tables,
                $registeredMapels,
                $seenStudents
            );
        }

        $descMissingClasses = $batchClasses;
        if (! empty($opts['sync_homeroom'])
            || ! empty($opts['sync_extracurriculars'])
            || ! empty($opts['sync_cocurricular'])
            || ! empty($opts['sync_scores'])
            || ! empty($opts['sync_learning_goals'])
        ) {
            $descMissingClasses = $this->fetchV2025RaporPdfBatch(
                $baseUrl,
                $cookies,
                $batchClasses,
                $remoteSemester,
                $mapelCatalog,
                $tables,
                $registeredMapels,
                $seenStudents,
                $clausesByGradeSubject,
                ! empty($opts['sync_learning_goals'])
            );
        }

        if (! empty($descMissingClasses) && (! empty($opts['sync_scores']) || ! empty($opts['sync_learning_goals']))) {
            $this->fetchV2025DescriptionsAndGoalsForClasses(
                $baseUrl,
                $cookies,
                $descMissingClasses,
                $remoteSemester,
                $tables,
                $seenStudents,
                $clausesByGradeSubject
            );
        }

        $studentLookup = $this->buildMasterStudentLookup($schoolClassId);
        $remoteStudentMap = $this->mapRemoteStudentsToLocal($tables['tabel_siswa'], $studentLookup);
        foreach (array_values($remoteStudentMap['matched']) as $localStudentId) {
            if (! isset($seenMatchedIds[$localStudentId])) {
                $seenMatchedIds[$localStudentId] = true;
                $summary['matched_students']++;
            }
        }

        $localStudentsById = ! empty($remoteStudentMap['matched'])
            ? Student::with(['user', 'schoolClass'])->whereIn('id', array_values($remoteStudentMap['matched']))->get()->keyBy('id')
            : collect();

        DB::transaction(function () use (
            $tables,
            $remoteStudentMap,
            $localStudentsById,
            $setting,
            $targetYearId,
            $targetSemester,
            $opts,
            &$touchedGoalIds,
            &$summary
        ): void {
            if (! empty($opts['sync_student_names'])) {
                $this->alignMatchedStudentNames(
                    $tables['tabel_siswa'],
                    $remoteStudentMap['matched'],
                    $localStudentsById,
                    $summary
                );
            }

            if (! empty($opts['sync_learning_goals'])) {
                $batchGoalIds = [];
                $batchGoalsCountBefore = $summary['learning_goals_synced'];
                $this->syncLearningGoalsFromTables(
                    $tables,
                    $targetSemester,
                    $summary,
                    false,
                    $batchGoalIds
                );
                $touchedGoalIds = array_values(array_unique(array_merge($touchedGoalIds, $batchGoalIds)));
                $summary['learning_goals_synced'] = count($touchedGoalIds) > 0
                    ? count($touchedGoalIds)
                    : $batchGoalsCountBefore;
            }

            if (! empty($opts['sync_scores'])) {
                $this->importSubjectScoresAndDescriptions(
                    $tables,
                    $remoteStudentMap['matched'],
                    $localStudentsById,
                    $targetYearId,
                    $targetSemester,
                    $summary
                );
            }

            if (! empty($opts['sync_cocurricular'])) {
                $this->importCocurricularData(
                    $tables,
                    $remoteStudentMap['matched'],
                    $localStudentsById,
                    $setting,
                    $targetYearId,
                    $targetSemester,
                    $summary
                );
            }

            if (! empty($opts['sync_extracurriculars'])) {
                $this->importExtracurricularScores(
                    $tables,
                    $remoteStudentMap['matched'],
                    $localStudentsById,
                    $targetYearId,
                    $targetSemester,
                    $summary
                );
            }

            if (! empty($opts['sync_homeroom'])) {
                $this->importHomeroomRecords(
                    $tables,
                    $remoteStudentMap['matched'],
                    $localStudentsById,
                    $targetYearId,
                    $targetSemester,
                    $summary
                );
            }
        });

        $state['cookies'] = $cookies;
        $state['seen_students'] = $seenStudents;
        $state['seen_matched_student_ids'] = $seenMatchedIds;
        $state['clauses_by_grade_subject'] = $clausesByGradeSubject;
        $state['touched_goal_ids'] = $touchedGoalIds;
        $state['summary'] = $summary;
        Cache::put("erapor_sync:{$syncToken}", $state, now()->addMinutes(30));

        return [
            'ok' => true,
            'processed_classes' => array_values($batchClasses),
            'summary' => $summary,
        ];
    }

    /**
     * Tahap 3 Sinkronisasi Bertahap:
     * Pangkas TP lama yang tidak ada di e-Rapor (bila sync penuh), perbarui checklist TP nilai,
     * simpan waktu sync terakhir, dan bersihkan cache token.
     *
     * @return array<string, mixed>
     */
    public function finalizeChunkedWebSync(KurnasSetting $setting, string $syncToken): array
    {
        $state = Cache::get("erapor_sync:{$syncToken}");
        if (! is_array($state)) {
            throw new RuntimeException('Sesi sinkronisasi bertahap sudah kedaluwarsa.');
        }

        $targetYearId = (int) $state['target_year_id'];
        $targetSemester = (string) $state['target_semester'];
        $schoolClassId = $state['school_class_id'] !== null ? (int) $state['school_class_id'] : null;
        $touchedGoalIds = array_values(array_unique((array) ($state['touched_goal_ids'] ?? [])));
        $statusReachable = ! empty($state['status_penilaian_ok']);
        $opts = (array) ($state['options'] ?? []);
        $summary = (array) ($state['summary'] ?? []);

        if ($schoolClassId === null && ! empty($opts['sync_learning_goals']) && ($statusReachable || ! empty($touchedGoalIds))) {
            $pruneQuery = KurnasLearningGoal::where('semester', $targetSemester);
            if (! empty($touchedGoalIds)) {
                $pruneQuery->whereNotIn('id', $touchedGoalIds);
            }
            $pruneQuery->delete();
        }

        if (! empty($opts['sync_learning_goals']) && ! empty($touchedGoalIds)) {
            $summary['learning_goals_synced'] = KurnasLearningGoal::where('semester', $targetSemester)
                ->whereIn('id', $touchedGoalIds)
                ->count();
        }

        // Pastikan seluruh skor semester aktif mengikat checklist optimal_tp_ids / improvement_tp_ids terbaru
        if (! empty($opts['sync_scores']) && ! empty($opts['sync_learning_goals'])) {
            $goalsBySubjectGrade = KurnasLearningGoal::where('semester', $targetSemester)
                ->get()
                ->groupBy(fn (KurnasLearningGoal $g): string => $g->subject_id.'|'.$g->grade);

            $scores = KurnasCourseScore::with(['courseClass.schoolClass'])
                ->where('academic_year_id', $targetYearId)
                ->where('semester', $targetSemester)
                ->whereNotNull('full_description')
                ->get();

            foreach ($scores as $scoreModel) {
                $fullDesc = trim((string) $scoreModel->full_description);
                $subjId = $scoreModel->courseClass?->subject_id;
                $grade = $scoreModel->courseClass?->schoolClass?->grade;
                if ($fullDesc === '' || ! $subjId || ! $grade) {
                    continue;
                }
                $parsedDesc = $this->splitDescriptionIntoOptimalAndImprovement($fullDesc);
                $optimalIds = [];
                $improvementIds = [];
                foreach ($goalsBySubjectGrade->get($subjId.'|'.$grade, collect()) as $tpGoal) {
                    if ($parsedDesc['optimal'] !== '' && str_contains($parsedDesc['optimal'], $tpGoal->description)) {
                        $optimalIds[] = $tpGoal->id;
                    }
                    if ($parsedDesc['improvement'] !== '' && str_contains($parsedDesc['improvement'], $tpGoal->description)) {
                        $improvementIds[] = $tpGoal->id;
                    }
                }
                $newOpt = ! empty($optimalIds) ? $optimalIds : null;
                $newImp = ! empty($improvementIds) ? $improvementIds : null;
                if ($scoreModel->optimal_tp_ids !== $newOpt || $scoreModel->improvement_tp_ids !== $newImp) {
                    $scoreModel->update([
                        'optimal_tp_ids' => $newOpt,
                        'improvement_tp_ids' => $newImp,
                    ]);
                }
            }
        }

        $setting->update([
            'erapor_web_last_synced_at' => now(),
            'erapor_web_last_summary' => $summary,
        ]);

        Cache::forget("erapor_sync:{$syncToken}");

        return $summary;
    }

    /**
     * Autentikasi multi-langkah ke web e-Rapor SMA (mendukung e-Rapor SMA v2025.1 & versi legacy v23).
     *
     * @return array{
     *   cookies: array<string, string>,
     *   semester: string,
     *   semesters: array<string, string>,
     *   school_name: string,
     *   version: string
     * }
     */
    protected function authenticateSession(
        string $baseUrl,
        string $username,
        string $password,
        string $requestedSemester,
        string $beban
    ): array {
        $cookies = [];
        [$loginPage, $loginUrl] = $this->resolveLoginPage($baseUrl, $cookies);
        $loginHtml = $loginPage->body();

        $semesters = $this->parseSelectOptions($loginHtml, 'semester');
        $effectiveSemester = $requestedSemester;
        if (! empty($semesters) && ! isset($semesters[$effectiveSemester])) {
            $keys = array_keys($semesters);
            $effectiveSemester = (string) ($keys[0] ?? $requestedSemester);
        }

        if ($this->isV2025LoginPage($loginHtml)) {
            return $this->authenticateV2025Session(
                $baseUrl,
                $loginUrl,
                $loginHtml,
                $cookies,
                $username,
                $password,
                $effectiveSemester,
                $semesters
            );
        }

        $loginResp = $this->requestWithCookies('POST', "{$baseUrl}/login/process", $cookies, [
            'username' => $username,
            'pass' => $password,
            'semester' => $effectiveSemester,
            'beban' => $beban !== '' ? $beban : 'SP',
            'password' => hash('sha512', $password),
        ], ['X-Requested-With' => 'XMLHttpRequest']);
        $this->mergeCookies($cookies, $loginResp);

        $json = $loginResp->json();
        if (! is_array($json) || ($json['type'] ?? null) !== 'success') {
            $rawMsg = is_array($json) ? (string) ($json['message'] ?? '') : '';
            $cleanMsg = trim(strip_tags($rawMsg));
            throw new RuntimeException($cleanMsg !== '' ? "Login e-Rapor gagal: {$cleanMsg}" : 'Login ke web e-Rapor gagal. Periksa URL, username, password, atau semester.');
        }

        $pilihResp = $this->requestWithCookies('GET', "{$baseUrl}/home/pilih_sekolah", $cookies);
        $this->mergeCookies($cookies, $pilihResp);

        $schoolName = 'SMA Terhubung';
        if (preg_match('/<title[^>]*>([^<]+)<\/title>/i', $pilihResp->body(), $titleMatch)) {
            $schoolName = trim(html_entity_decode(strip_tags($titleMatch[1]), ENT_QUOTES, 'UTF-8'));
        }

        if (preg_match('/home\/akses\/[^\s"\'<>]+/i', $pilihResp->body(), $aksesMatch)) {
            $aksesUrl = "{$baseUrl}/".ltrim($aksesMatch[0], '/');
            $aksesResp = $this->requestWithCookies('GET', $aksesUrl, $cookies);
            $this->mergeCookies($cookies, $aksesResp);

            if (preg_match('/<b[^>]*>([^<]*SMA[^<]*)<\/b>/i', $aksesResp->body(), $nameMatch)) {
                $schoolName = trim(strip_tags($nameMatch[1]));
            }
        }

        return [
            'cookies' => $cookies,
            'semester' => $effectiveSemester,
            'semesters' => $semesters,
            'school_name' => $schoolName,
            'version' => 'legacy',
        ];
    }

    /**
     * Resolusi halaman login yang valid antara endpoint legacy (/login/login) dan e-Rapor v2025.1 (/ atau /login).
     *
     * @param  array<string, string>  $cookies
     * @return array{0: Response, 1: string}
     */
    protected function resolveLoginPage(string $baseUrl, array &$cookies): array
    {
        $candidates = ["{$baseUrl}/login/login", "{$baseUrl}/", "{$baseUrl}/login"];
        $lastStatus = 0;

        foreach ($candidates as $candidateUrl) {
            $resp = $this->requestWithCookies('GET', $candidateUrl, $cookies);
            $this->mergeCookies($cookies, $resp);
            $lastStatus = $resp->status();
            $body = $resp->body();

            if ($lastStatus === 502 && (stripos($body, 'no such host') !== false || stripos($body, 'lookup ') !== false)) {
                $host = (string) (parse_url($baseUrl, PHP_URL_HOST) ?: $baseUrl);
                throw new RuntimeException(
                    "Domain web e-Rapor '{$host}' tidak ditemukan di DNS (NXDOMAIN / no such host). Pastikan domain sudah mengarah ke server e-Rapor atau gunakan server aktif."
                );
            }

            if ($resp->successful() && $this->looksLikeLoginPage($body)) {
                return [$resp, $candidateUrl];
            }
        }

        throw new RuntimeException(
            "Halaman login web e-Rapor di {$baseUrl} tidak ditemukan atau tidak sesuai format e-Rapor SMA (HTTP {$lastStatus})."
        );
    }

    protected function looksLikeLoginPage(string $html): bool
    {
        if (trim($html) === '') {
            return false;
        }

        return preg_match('/<select[^>]*id=["\']semester["\']/i', $html) === 1
            || stripos($html, 'login/cekuser') !== false
            || stripos($html, 'login/process') !== false
            || preg_match('/name=["\']username["\']/i', $html) === 1;
    }

    protected function isV2025LoginPage(string $html): bool
    {
        return stripos($html, 'login/cekuser') !== false
            || stripos($html, 'csrf_test_name') !== false
            || preg_match('/<select[^>]*id=["\']sekolahid["\']/i', $html) === 1;
    }

    /**
     * @param  array<string, string>  $cookies
     * @param  array<string, string>  $semesters
     * @return array{
     *   cookies: array<string, string>,
     *   semester: string,
     *   semesters: array<string, string>,
     *   school_name: string,
     *   version: string
     * }
     */
    protected function authenticateV2025Session(
        string $baseUrl,
        string $loginUrl,
        string $loginHtml,
        array &$cookies,
        string $username,
        string $password,
        string $effectiveSemester,
        array $semesters
    ): array {
        $csrfToken = $this->extractCsrfToken($loginHtml, $cookies);
        $schools = $this->parseSelectOptions($loginHtml, 'sekolahid');
        $schoolId = (string) (array_key_first($schools) ?? '');
        $schoolLabel = $schoolId !== '' ? trim((string) ($schools[$schoolId] ?? '')) : '';

        $form = [
            'username' => $username,
            'pass' => $password,
            'semester' => $effectiveSemester,
            'password' => hash('sha512', $password),
        ];

        if ($csrfToken !== '') {
            $form['csrf_test_name'] = $csrfToken;
        }
        if ($schoolId !== '') {
            $form['sekolahid'] = $schoolId;
            $form['nm_sek'] = ' '.$schoolLabel;
        }

        $loginResp = $this->requestWithCookies(
            'POST',
            "{$baseUrl}/login/cekuser",
            $cookies,
            $form,
            [
                'X-Requested-With' => 'XMLHttpRequest',
                'Referer' => $loginUrl,
            ]
        );
        $this->mergeCookies($cookies, $loginResp);

        $json = $loginResp->json();
        if (! is_array($json) || ($json['type'] ?? null) !== 'success') {
            $rawMsg = is_array($json) ? (string) ($json['message'] ?? $json['title'] ?? '') : '';
            $cleanMsg = trim(strip_tags($rawMsg));
            $status = $loginResp->status();
            throw new RuntimeException(
                $cleanMsg !== ''
                    ? "Login e-Rapor gagal: {$cleanMsg}"
                    : "Login ke web e-Rapor v2025 gagal (HTTP {$status}). Periksa URL, username, password, atau semester."
            );
        }

        $dashResp = $this->requestWithCookies('GET', "{$baseUrl}/dashboard/admin", $cookies, [], ['Referer' => $loginUrl]);
        $this->mergeCookies($cookies, $dashResp);
        if (! $dashResp->successful()) {
            $dashResp = $this->requestWithCookies('GET', "{$baseUrl}/dashboard", $cookies, [], ['Referer' => $loginUrl]);
            $this->mergeCookies($cookies, $dashResp);
        }

        $dashBody = $dashResp->body();
        if (stripos($dashBody, 'login/cekuser') !== false && stripos($dashBody, 'logout') === false) {
            throw new RuntimeException('Autentikasi berhasil di tahap awal, namun sesi dashboard e-Rapor tidak aktif (cek cookie / CSRF server).');
        }

        $schoolName = $schoolLabel !== '' ? $schoolLabel : 'SMA Terhubung';
        if ($schoolLabel === '' && preg_match('/<title[^>]*>([^<]+)<\/title>/i', $dashBody, $titleMatch)) {
            $candidateTitle = trim(html_entity_decode(strip_tags($titleMatch[1]), ENT_QUOTES, 'UTF-8'));
            if ($candidateTitle !== '') {
                $schoolName = $candidateTitle;
            }
        }

        return [
            'cookies' => $cookies,
            'semester' => $effectiveSemester,
            'semesters' => $semesters,
            'school_name' => $schoolName,
            'version' => '2025.1',
        ];
    }

    /**
     * @param  array<string, string>  $cookies
     */
    protected function extractCsrfToken(string $html, array $cookies): string
    {
        if (preg_match('/<input[^>]*name=["\']csrf_test_name["\'][^>]*value=["\']([^"\']+)["\']/i', $html, $m)
            || preg_match('/<input[^>]*value=["\']([^"\']+)["\'][^>]*name=["\']csrf_test_name["\']/i', $html, $m)) {
            return trim($m[1]);
        }

        return trim((string) ($cookies['csrf_cookie_name'] ?? ''));
    }

    /**
     * Unduh & ekstrak seluruh tabel JSON dari endpoint backup_prefill (.fbr bersarang ZIP)
     * atau fallback Leger Excel (.xlsx) untuk e-Rapor SMA v2025.1.
     *
     * @param  array<string, string>  $cookies
     * @return array<string, array<int, array<string, mixed>>>
     */
    protected function downloadAndExtractFbrTables(
        string $baseUrl,
        array &$cookies,
        string $semester,
        string $semesterLabel,
        string $eraporVersion = 'legacy',
        ?int $schoolClassId = null,
        array $options = []
    ): array {
        if ($eraporVersion === '2025.1') {
            return $this->extractTablesFrom2025Leger($baseUrl, $cookies, $schoolClassId, $semester, $options);
        }

        $prefillResp = $this->requestWithCookies('POST', "{$baseUrl}/backup_file/backup_prefill", $cookies, [
            'semester' => $semester,
            'nm_semester' => $semesterLabel,
        ], ['X-Requested-With' => 'XMLHttpRequest']);
        $this->mergeCookies($cookies, $prefillResp);

        $body = $prefillResp->body();
        if (! preg_match('/backup\/[^\s"\'<>]+\.fbr/i', $body, $match)) {
            if ($prefillResp->status() === 404) {
                return $this->extractTablesFrom2025Leger($baseUrl, $cookies, $schoolClassId, $semester, $options);
            }

            throw new RuntimeException('Web e-Rapor tidak mengembalikan tautan berkas backup (.fbr). Pastikan role akun di e-Rapor memiliki hak Admin / Backup.');
        }

        $downloadUrl = "{$baseUrl}/".ltrim(str_replace('\\/', '/', $match[0]), '/');
        $fbrResp = $this->requestWithCookies('GET', $downloadUrl, $cookies, [], [], 120);
        if (! $fbrResp->successful() || strlen($fbrResp->body()) < 64) {
            throw new RuntimeException('Gagal mengunduh arsip backup (.fbr) dari server e-Rapor.');
        }

        $outerEntries = PurePhpZip::readEntriesFromBinary($fbrResp->body());
        $allTables = [];

        foreach ($outerEntries as $entryName => $entryBinary) {
            $lowerName = strtolower($entryName);
            if (str_ends_with($lowerName, '.json')) {
                $this->mergeDecodedJsonTables($entryBinary, $allTables);
            } elseif (str_ends_with($lowerName, '.fbr') || str_ends_with($lowerName, '.zip') || str_ends_with($lowerName, '.xsp')) {
                $innerEntries = PurePhpZip::readEntriesFromBinary($entryBinary);
                foreach ($innerEntries as $innerName => $innerContent) {
                    if (str_ends_with(strtolower($innerName), '.json')) {
                        $this->mergeDecodedJsonTables($innerContent, $allTables);
                    }
                }
            }
        }

        if (empty($allTables)) {
            throw new RuntimeException('Arsip .fbr berhasil diunduh, namun tidak berisi data tabel JSON yang dapat dibaca.');
        }

        return $allTables;
    }

    /**
     * Ekstrak seluruh data e-Rapor SMA v2025.1 yang tersedia (daftar siswa /data_siswa, identitas/tanggal rapor,
     * tema & kegiatan kokurikuler 2025, serta Leger Excel /download_leger -> .xlsx).
     *
     * @param  array<string, string>  $cookies
     * @return array<string, mixed>
     */
    protected function extractTablesFrom2025Leger(
        string $baseUrl,
        array &$cookies,
        ?int $schoolClassId = null,
        string $semester = '',
        array $options = []
    ): array {
        $mapelCatalog = $this->fetchV2025MapelCatalog($baseUrl, $cookies);
        $legerPage = $this->requestWithCookies('GET', "{$baseUrl}/leger_kelas", $cookies);
        $this->mergeCookies($cookies, $legerPage);

        if (! $legerPage->successful()) {
            throw new RuntimeException('Halaman Leger Nilai (/leger_kelas) pada e-Rapor v2025.1 tidak dapat diakses.');
        }

        $kelasOptions = $this->parseSelectOptions($legerPage->body(), 'kelas');
        if (empty($kelasOptions)) {
            throw new RuntimeException('Daftar kelas Leger pada web e-Rapor v2025.1 kosong atau tidak ditemukan.');
        }

        if ($schoolClassId !== null) {
            $localClass = SchoolClass::find($schoolClassId);
            if ($localClass) {
                $targetNorm = $this->normName($localClass->name);
                $filtered = array_filter(
                    $kelasOptions,
                    fn (string $label): bool => $this->normName($label) === $targetNorm
                );
                if (! empty($filtered)) {
                    $kelasOptions = $filtered;
                }
            }
        }

        $tables = [
            'tabel_siswa' => [],
            'tabel_mapel' => [],
            'tabel_nilaiakhir' => [],
            'tabel_deskripsi' => [],
            'tabel_tp' => [],
            'tabel_kehadiran' => [],
            'tabel_cat_wali' => [],
            'tabel_kenaikan' => [],
            'tabel_kelas_ekskul' => [],
            'tabel_nilai_ekstra' => [],
            'kegiatan_kokurikuler' => [],
            'tabel_pdf_kokurikuler' => [],
            '_pdf_ekskul_pd_ids' => [],
            '_pdf_koku_checked_pd_ids' => [],
            '_authoritative_score_sync' => (bool) ($options['sync_scores'] ?? true),
            '_meta' => [],
            '_subject_mappings' => [],
            '_status_penilaian_ok' => false,
        ];

        $registeredMapels = [];
        $seenStudents = [];
        $syncScores = (bool) ($options['sync_scores'] ?? true);
        $syncCocurricular = (bool) ($options['sync_cocurricular'] ?? true);
        $syncExtracurriculars = (bool) ($options['sync_extracurriculars'] ?? true);
        $syncHomeroom = (bool) ($options['sync_homeroom'] ?? true);
        $syncLearningGoals = (bool) ($options['sync_learning_goals'] ?? true);

        $this->fetchV2025StudentsIntoTables($baseUrl, $cookies, $tables, $seenStudents);
        $this->fetchV2025SchoolAndReportMeta($baseUrl, $cookies, $semester, $tables);
        $this->fetchV2025SubjectMapping($baseUrl, $cookies, $tables);
        if ($syncCocurricular) {
            $this->fetchV2025CocurricularSetup($baseUrl, $cookies, $tables);
        }

        $needsAllClasses = $syncHomeroom || $syncExtracurriculars || $syncCocurricular;
        $statusReachable = false;
        $activeScoreClasses = $this->fetchV2025ActiveClassesStatus(
            $baseUrl,
            $cookies,
            $kelasOptions,
            $semester,
            $statusReachable
        );
        $tables['_status_penilaian_ok'] = $statusReachable;

        $legerTargetClasses = $needsAllClasses
            ? $kelasOptions
            : (($statusReachable && ! empty($activeScoreClasses))
                ? $activeScoreClasses
                : ($statusReachable ? [] : $kelasOptions));

        if ($syncScores || $syncHomeroom) {
            $this->fetchV2025LegerXlsxBatch(
                $baseUrl,
                $cookies,
                $legerTargetClasses,
                $mapelCatalog,
                $tables,
                $registeredMapels,
                $seenStudents
            );
        }

        $clausesByGradeSubject = [];
        $pdfTargetClasses = $needsAllClasses ? $kelasOptions : $legerTargetClasses;
        $descMissingClasses = $pdfTargetClasses;

        if ($syncHomeroom || $syncExtracurriculars || $syncCocurricular || $syncScores || $syncLearningGoals) {
            $descMissingClasses = $this->fetchV2025RaporPdfBatch(
                $baseUrl,
                $cookies,
                $pdfTargetClasses,
                $semester,
                $mapelCatalog,
                $tables,
                $registeredMapels,
                $seenStudents,
                $clausesByGradeSubject,
                $syncLearningGoals
            );
        }

        if (! empty($descMissingClasses) && ($syncScores || $syncLearningGoals)) {
            $fallbackDescTargets = ! empty($activeScoreClasses)
                ? array_intersect_key($activeScoreClasses, $descMissingClasses)
                : [];
            if (! empty($fallbackDescTargets)) {
                $this->fetchV2025DescriptionsAndGoalsForClasses(
                    $baseUrl,
                    $cookies,
                    $fallbackDescTargets,
                    $semester,
                    $tables,
                    $seenStudents,
                    $clausesByGradeSubject
                );
            }
        }

        if (empty($tables['tabel_siswa'])) {
            throw new RuntimeException('Tidak ada data siswa atau file Leger (.xlsx) yang dapat dibaca dari web e-Rapor v2025.1.');
        }

        return $tables;
    }

    /**
     * Unduh dan parsing file Leger .xlsx untuk daftar kelas secara paralel (Http::pool).
     *
     * @param  array<string, string>  $cookies
     * @param  array<string, string>  $targetClasses
     * @param  array<int, array<string, mixed>>  $mapelCatalog
     * @param  array<string, mixed>  $tables
     * @param  array<string, string>  $registeredMapels
     * @param  array<string, string>  $seenStudents
     */
    protected function fetchV2025LegerXlsxBatch(
        string $baseUrl,
        array &$cookies,
        array $targetClasses,
        array $mapelCatalog,
        array &$tables,
        array &$registeredMapels,
        array &$seenStudents
    ): void {
        if (empty($targetClasses)) {
            return;
        }

        $cookieHeader = $this->buildCookieHeader($cookies);
        foreach (array_chunk($targetClasses, 8, true) as $classChunk) {
            $dlResponses = Http::pool(function ($pool) use ($classChunk, $baseUrl, $cookieHeader): void {
                foreach ($classChunk as $kelasUuid => $kelasName) {
                    $pool->as((string) $kelasUuid)
                        ->connectTimeout(25)
                        ->timeout(45)
                        ->withoutVerifying()
                        ->withHeaders([
                            'Cookie' => $cookieHeader,
                            'X-Requested-With' => 'XMLHttpRequest',
                            'Referer' => "{$baseUrl}/leger_kelas",
                        ])
                        ->asForm()
                        ->post("{$baseUrl}/download_leger", ['idkelas' => $kelasUuid]);
                }
            });

            $xlsxUrls = [];
            foreach ($classChunk as $kelasUuid => $kelasName) {
                $dlResp = $dlResponses[(string) $kelasUuid] ?? null;
                if (! ($dlResp instanceof Response) || ! $dlResp->successful()) {
                    $dlResp = $this->requestWithCookies(
                        'POST',
                        "{$baseUrl}/download_leger",
                        $cookies,
                        ['idkelas' => $kelasUuid],
                        ['X-Requested-With' => 'XMLHttpRequest', 'Referer' => "{$baseUrl}/leger_kelas"],
                        60
                    );
                }
                if ($dlResp instanceof Response) {
                    $this->mergeCookies($cookies, $dlResp);
                    $relPath = trim(str_replace('\\/', '/', trim($dlResp->body())), " \t\n\r\0\x0B\"'");
                    if ($relPath !== '' && str_contains(strtolower($relPath), '.xlsx')) {
                        $encodedSegments = array_map('rawurlencode', explode('/', ltrim($relPath, '/')));
                        $xlsxUrls[(string) $kelasUuid] = "{$baseUrl}/".implode('/', $encodedSegments);
                    }
                }
            }

            if (empty($xlsxUrls)) {
                continue;
            }

            $cookieHeader = $this->buildCookieHeader($cookies);
            $xlsxResponses = Http::pool(function ($pool) use ($xlsxUrls, $baseUrl, $cookieHeader): void {
                foreach ($xlsxUrls as $kelasUuid => $xlsxUrl) {
                    $pool->as((string) $kelasUuid)
                        ->connectTimeout(25)
                        ->timeout(60)
                        ->withoutVerifying()
                        ->withHeaders([
                            'Cookie' => $cookieHeader,
                            'Referer' => "{$baseUrl}/leger_kelas",
                        ])
                        ->get($xlsxUrl);
                }
            });

            foreach ($xlsxUrls as $kelasUuid => $xlsxUrl) {
                $xlsxResp = $xlsxResponses[(string) $kelasUuid] ?? null;
                if (! ($xlsxResp instanceof Response) || ! $xlsxResp->successful() || ! str_starts_with($xlsxResp->body(), 'PK')) {
                    $xlsxResp = $this->requestWithCookies('GET', $xlsxUrl, $cookies, [], ['Referer' => "{$baseUrl}/leger_kelas"], 60);
                }
                if ($xlsxResp instanceof Response && $xlsxResp->successful() && str_starts_with($xlsxResp->body(), 'PK')) {
                    $this->parse2025LegerXlsxIntoTables(
                        $xlsxResp->body(),
                        $mapelCatalog,
                        $tables,
                        $registeredMapels,
                        $seenStudents
                    );
                }
            }
        }
    }

    /**
     * Unduh dan parsing file PDF Rapor resmi (/buat_rapor_merdeka25) dari e-Rapor v2025.1
     * untuk menarik Catatan Wali Kelas, Ketidakhadiran, Kenaikan, Ekstrakurikuler, Kokurikuler,
     * serta pelengkap nilai & deskripsi capaian kompetensi per siswa secara identik.
     *
     * @param  array<string, string>  $cookies
     * @param  array<string, string>  $targetClasses
     * @param  array<int, array<string, mixed>>  $mapelCatalog
     * @param  array<string, mixed>  $tables
     * @param  array<string, string>  $registeredMapels
     * @param  array<string, string>  $seenStudents
     * @param  array<string, array<string, mixed>>  $clausesByGradeSubject
     * @return array<string, string> Daftar kelas [uuid => name] yang belum memiliki PDF sehingga perlu fallback modal
     */
    protected function fetchV2025RaporPdfBatch(
        string $baseUrl,
        array &$cookies,
        array $targetClasses,
        string $remoteSemester,
        array $mapelCatalog,
        array &$tables,
        array &$registeredMapels,
        array &$seenStudents,
        array &$clausesByGradeSubject = [],
        bool $rebuildLearningGoals = false
    ): array {
        if (empty($targetClasses)) {
            return [];
        }

        $smtke = ($remoteSemester !== '' && str_ends_with($remoteSemester, '2')) ? '2' : '1';
        $cookieHeader = $this->buildCookieHeader($cookies);
        $missingClasses = $targetClasses;
        $parsedAnyPdf = false;

        foreach (array_chunk($targetClasses, 4, true) as $classChunk) {
            $genResponses = Http::pool(function ($pool) use ($classChunk, $baseUrl, $cookieHeader, $smtke): void {
                foreach ($classChunk as $kelasUuid => $kelasName) {
                    $pool->as((string) $kelasUuid)
                        ->connectTimeout(25)
                        ->timeout(90)
                        ->withoutVerifying()
                        ->withHeaders([
                            'Cookie' => $cookieHeader,
                            'X-Requested-With' => 'XMLHttpRequest',
                            'Referer' => "{$baseUrl}/nilai_rapor",
                        ])
                        ->asForm()
                        ->post("{$baseUrl}/buat_rapor_merdeka25", [
                            'rombel' => (string) $kelasUuid,
                            'smtke' => $smtke,
                            'kertas' => 'KA4',
                            'kiri' => '10',
                            'kanan' => '10',
                            'atas' => '10',
                            'bawah' => '10',
                            'isittd' => '1',
                            'halawal' => '1',
                            'posisittdks' => '0',
                            'isiwali' => '1',
                        ]);
                }
            });

            $pdfUrls = [];
            foreach ($classChunk as $kelasUuid => $kelasName) {
                $genResp = $genResponses[(string) $kelasUuid] ?? null;
                if (! ($genResp instanceof Response) || (! $genResp->successful() && $genResp->status() !== 404)) {
                    $genResp = $this->requestWithCookies(
                        'POST',
                        "{$baseUrl}/buat_rapor_merdeka25",
                        $cookies,
                        [
                            'rombel' => (string) $kelasUuid,
                            'smtke' => $smtke,
                            'kertas' => 'KA4',
                            'kiri' => '10',
                            'kanan' => '10',
                            'atas' => '10',
                            'bawah' => '10',
                            'isittd' => '1',
                            'halawal' => '1',
                            'posisittdks' => '0',
                            'isiwali' => '1',
                        ],
                        ['X-Requested-With' => 'XMLHttpRequest', 'Referer' => "{$baseUrl}/nilai_rapor"],
                        90
                    );
                }

                if ($genResp instanceof Response && $genResp->successful()) {
                    $this->mergeCookies($cookies, $genResp);
                    $decoded = json_decode($genResp->body(), true);
                    if (is_array($decoded) && ! empty($decoded['download']) && is_string($decoded['download'])) {
                        $rawDownload = trim(str_replace('\\/', '/', $decoded['download']));
                        if (str_starts_with($rawDownload, 'http://') || str_starts_with($rawDownload, 'https://')) {
                            $pdfUrls[(string) $kelasUuid] = ['url' => $rawDownload, 'kelas' => (string) $kelasName];
                        } else {
                            $encodedSegs = array_map('rawurlencode', explode('/', ltrim($rawDownload, '/')));
                            $pdfUrls[(string) $kelasUuid] = ['url' => "{$baseUrl}/".implode('/', $encodedSegs), 'kelas' => (string) $kelasName];
                        }
                    }
                }
            }

            if (empty($pdfUrls)) {
                continue;
            }

            $cookieHeader = $this->buildCookieHeader($cookies);
            $pdfResponses = Http::pool(function ($pool) use ($pdfUrls, $baseUrl, $cookieHeader): void {
                foreach ($pdfUrls as $kelasUuid => $info) {
                    $pool->as((string) $kelasUuid)
                        ->connectTimeout(25)
                        ->timeout(90)
                        ->withoutVerifying()
                        ->withHeaders([
                            'Cookie' => $cookieHeader,
                            'Referer' => "{$baseUrl}/nilai_rapor",
                        ])
                        ->get($info['url']);
                }
            });

            foreach ($pdfUrls as $kelasUuid => $info) {
                $pdfResp = $pdfResponses[(string) $kelasUuid] ?? null;
                if (! ($pdfResp instanceof Response) || ! $pdfResp->successful() || ! str_starts_with($pdfResp->body(), '%PDF-')) {
                    $pdfResp = $this->requestWithCookies('GET', $info['url'], $cookies, [], ['Referer' => "{$baseUrl}/nilai_rapor"], 90);
                }
                if ($pdfResp instanceof Response && $pdfResp->successful() && str_starts_with($pdfResp->body(), '%PDF-')) {
                    $hasStudents = $this->parseOfficialRaporPdfIntoTables(
                        $pdfResp->body(),
                        $info['kelas'],
                        $mapelCatalog,
                        $tables,
                        $registeredMapels,
                        $seenStudents,
                        $clausesByGradeSubject
                    );
                    if ($hasStudents) {
                        unset($missingClasses[(string) $kelasUuid]);
                        $parsedAnyPdf = true;
                    }
                }
            }
        }

        if ($parsedAnyPdf && $rebuildLearningGoals && ! empty($clausesByGradeSubject)) {
            foreach ($clausesByGradeSubject as $bucket) {
                $tpList = $this->reconstructLearningGoalsFromDescriptions(array_keys($bucket['descriptions'] ?? []));
                foreach ($tpList as $idx => $tpText) {
                    $tables['tabel_tp'][] = [
                        'grade' => $bucket['grade'],
                        'fase' => $bucket['fase'],
                        'nm_mapel' => $bucket['mapel'],
                        'kelas_names' => array_keys($bucket['kelas_names'] ?? []),
                        'code' => 'TP '.($idx + 1),
                        'description' => $tpText,
                    ];
                }
            }
        }

        return $missingClasses;
    }

    /**
     * Ekstrak seluruh data Rapor resmi per siswa dari file PDF FPDF e-Rapor SMA v2025.1.
     *
     * @param  array<int, array<string, mixed>>  $mapelCatalog
     * @param  array<string, mixed>  $tables
     * @param  array<string, string>  $registeredMapels
     * @param  array<string, string>  $seenStudents
     * @param  array<string, array<string, mixed>>  $clausesByGradeSubject
     */
    protected function parseOfficialRaporPdfIntoTables(
        string $pdfBytes,
        string $kelasName,
        array $mapelCatalog,
        array &$tables,
        array &$registeredMapels,
        array &$seenStudents,
        array &$clausesByGradeSubject = []
    ): bool {
        $streamPages = $this->extractPdfStreamsWithMeta($pdfBytes);
        if (empty($streamPages)) {
            return false;
        }

        $studentGroups = [];
        foreach ($streamPages as $pageData) {
            $items = $pageData['items'];
            $idInfo = $this->extractPdfPageIdentity($items, $kelasName);
            $name = $idInfo['name'];
            $nis = $idInfo['nis'];
            $nisn = $idInfo['nisn'];

            $groupKey = $nisn !== ''
                ? 'nisn:'.$nisn
                : ($nis !== '' ? 'nis:'.$nis : ($name !== '' ? 'name:'.$this->normName($name) : ''));

            if ($groupKey === '') {
                continue;
            }

            if (! isset($studentGroups[$groupKey])) {
                $studentGroups[$groupKey] = [
                    'name' => $name,
                    'nis' => $nis,
                    'nisn' => $nisn,
                    'kelas' => $idInfo['kelas'],
                    'fase' => $idInfo['fase'],
                    'pages' => [],
                    'boxes' => [],
                ];
            } else {
                if ($studentGroups[$groupKey]['name'] === '' && $name !== '') {
                    $studentGroups[$groupKey]['name'] = $name;
                }
                if ($studentGroups[$groupKey]['fase'] === '' && $idInfo['fase'] !== '') {
                    $studentGroups[$groupKey]['fase'] = $idInfo['fase'];
                }
            }

            $studentGroups[$groupKey]['pages'][] = $items;
            $studentGroups[$groupKey]['boxes'][] = $pageData['boxes'];
        }

        $kelasGrade = '';
        if (preg_match('/^(XII|XI|X)\b/i', trim($kelasName), $gm)) {
            $kelasGrade = strtoupper($gm[1]);
        }

        foreach ($studentGroups as $group) {
            $pdId = $this->registerBatchStudentIntoTables(
                $group['name'],
                $group['nis'],
                $group['nisn'],
                $tables,
                $seenStudents
            );

            $this->extractPdfHomeroomAndExtraFromPages($pdId, $group['pages'], $tables);
            $this->extractPdfCocurricularFromPages($pdId, $group['fase'], $kelasGrade, $group['pages'], $tables);
            $this->extractPdfSubjectsFromPages(
                $pdId,
                $kelasName,
                $kelasGrade,
                $group['pages'],
                $tables,
                $registeredMapels,
                $clausesByGradeSubject,
                $group['boxes']
            );
        }

        return ! empty($studentGroups);
    }

    /**
     * Dekompres stream halaman FPDF dan baca koordinat teks (abaikan dry-run measurement x > 650).
     *
     * @return array<int, array<int, array{x: float, y: float, t: string}>>
     */
    protected function extractPdfTextPages(string $pdfBytes): array
    {
        return array_column($this->extractPdfStreamsWithMeta($pdfBytes), 'items');
    }

    /**
     * Dekompres stream halaman FPDF beserta kotak batas sel tabel (`re S`) agar teks deskripsi
     * pada baris tinggi tidak melompat ke baris tetangga.
     *
     * @return array<int, array{
     *   items: array<int, array{x: float, y: float, t: string}>,
     *   boxes: array<int, array{x: float, w: float, bottom: float, top: float}>
     * }>
     */
    protected function extractPdfStreamsWithMeta(string $pdfBytes): array
    {
        $pages = [];
        $offset = 0;

        while (($pos = strpos($pdfBytes, 'stream', $offset)) !== false) {
            $prevChar = $pos > 0 ? $pdfBytes[$pos - 1] : "\n";
            if (! ctype_space($prevChar) && $prevChar !== '>') {
                $offset = $pos + 6;

                continue;
            }

            $afterTwo = substr($pdfBytes, $pos + 6, 2);
            if ($afterTwo === "\r\n") {
                $dataStart = $pos + 8;
            } elseif (($pdfBytes[$pos + 6] ?? '') === "\n" || ($pdfBytes[$pos + 6] ?? '') === "\r") {
                $dataStart = $pos + 7;
            } else {
                $offset = $pos + 6;

                continue;
            }

            $endPos = strpos($pdfBytes, 'endstream', $dataStart);
            if ($endPos === false) {
                break;
            }

            $raw = substr($pdfBytes, $dataStart, $endPos - $dataStart);
            $offset = $endPos + 9;

            $dec = @gzuncompress(rtrim($raw, "\r\n"));
            if ($dec === false) {
                $dec = @gzuncompress($raw);
            }
            if ($dec === false || (! str_contains($dec, 'Tj') && ! str_contains($dec, 'Td'))) {
                continue;
            }

            $items = [];
            if (preg_match_all('/([0-9.\-]+)\s+([0-9.\-]+)\s+Td\s*\(((?:\\\\.|[^\\\\()])*)\)\s*Tj/s', $dec, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $m) {
                    $x = (float) $m[1];
                    $y = (float) $m[2];
                    if ($x > 650 || $x < 0) {
                        continue;
                    }

                    $rawStr = preg_replace_callback('/\\\\([0-7]{1,3}|n|r|t|\\\\|\(|\))/', static function (array $em): string {
                        return match ($em[1]) {
                            'n' => "\n",
                            'r' => "\r",
                            't' => "\t",
                            '\\' => '\\',
                            '(' => '(',
                            ')' => ')',
                            default => chr((int) octdec($em[1])),
                        };
                    }, $m[3]);

                    $utf8 = @mb_convert_encoding((string) $rawStr, 'UTF-8', 'ISO-8859-1');
                    $cleaned = trim((string) preg_replace('/[ \t]+/', ' ', str_replace(["\t", "\xC2\xA0", "\r"], [' ', ' ', ' '], (string) $utf8)));
                    if ($cleaned !== '') {
                        $items[] = ['x' => $x, 'y' => $y, 't' => $cleaned];
                    }
                }
            }

            $boxes = [];
            if (preg_match_all('/([0-9.\-]+)\s+([0-9.\-]+)\s+([0-9.\-]+)\s+([0-9.\-]+)\s+re\s+S\b/', $dec, $boxMatches, PREG_SET_ORDER)) {
                foreach ($boxMatches as $bm) {
                    $bx = (float) $bm[1];
                    $by = (float) $bm[2];
                    $bw = (float) $bm[3];
                    $bh = (float) $bm[4];
                    if ($bx < 0 || $bx > 650 || abs($bh) < 12) {
                        continue;
                    }
                    $bottom = min($by, $by + $bh);
                    $top = max($by, $by + $bh);
                    if ($bottom >= 25 && $top <= 810) {
                        $boxes[] = [
                            'x' => $bx,
                            'w' => $bw,
                            'bottom' => $bottom,
                            'top' => $top,
                        ];
                    }
                }
            }

            if (! empty($items)) {
                $pages[] = [
                    'items' => $items,
                    'boxes' => $boxes,
                ];
            }
        }

        return $pages;
    }

    /**
     * @param  array<int, array{x: float, y: float, t: string}>  $items
     * @return array{name: string, nis: string, nisn: string, kelas: string, fase: string}
     */
    protected function extractPdfPageIdentity(array $items, string $fallbackKelas): array
    {
        $name = '';
        $nis = '';
        $nisn = '';
        $kelas = $fallbackKelas;
        $fase = '';

        foreach ($items as $it) {
            $t = $it['t'];
            if ($t === ':') {
                continue;
            }

            if ($it['y'] >= 795 && $it['y'] <= 820) {
                if ($it['x'] >= 138 && $it['x'] <= 240 && $name === '' && stripos($t, 'Nama Murid') === false) {
                    $name = $t;
                } elseif ($it['x'] >= 508 && stripos($t, 'Kelas') === false) {
                    $kelas = $t;
                }
            } elseif ($it['y'] >= 780 && $it['y'] < 795) {
                if ($it['x'] >= 138 && $it['x'] <= 240 && str_contains($t, '/')) {
                    $parts = explode('/', $t, 2);
                    $pNis = trim($parts[0] ?? '');
                    $pNisn = trim($parts[1] ?? '');
                    $nis = $pNis === '-' ? '' : $pNis;
                    $nisn = $pNisn === '-' ? '' : $pNisn;
                } elseif ($it['x'] >= 508 && $fase === '') {
                    $fase = strtoupper(trim($t));
                }
            } elseif ($it['y'] < 35 && $it['x'] < 450 && str_contains($t, '|') && $name === '') {
                $segs = array_map('trim', explode('|', $t));
                if (count($segs) >= 2 && $segs[1] !== '') {
                    $name = $segs[1];
                }
                if (count($segs) >= 3 && $segs[2] !== '-' && $nis === '') {
                    $nis = $segs[2];
                }
            }
        }

        return [
            'name' => $name,
            'nis' => $nis,
            'nisn' => $nisn,
            'kelas' => $kelas,
            'fase' => $fase,
        ];
    }

    /**
     * Ekstrak Ketidakhadiran, Catatan Wali Kelas, Keputusan Kenaikan, & Ekstrakurikuler otoritatif dari halaman PDF siswa.
     *
     * @param  array<int, array<int, array{x: float, y: float, t: string}>>  $pages
     * @param  array<string, mixed>  $tables
     */
    protected function extractPdfHomeroomAndExtraFromPages(string $pdId, array $pages, array &$tables): void
    {
        $catNoteParts = [];
        $foundCatHeader = false;
        $foundAttHeader = false;
        $att = ['sakit' => 0, 'izin' => 0, 'alpa' => 0];
        $foundStatus = null;
        $foundStudentSection = false;
        $ekskulDedup = [];

        foreach ($pages as $items) {
            $foundStudentSection = true;
            $ekskulHeaderY = null;
            $ketidakhadiranY = null;
            $catWaliY = null;
            $tanggapanY = null;
            $footerSigY = null;

            foreach ($items as $it) {
                $t = $it['t'];
                if ($t === 'Ekstrakurikuler' && $it['x'] >= 45 && $it['x'] < 160 && $it['y'] < 760) {
                    $ekskulHeaderY = $ekskulHeaderY === null ? $it['y'] : max($ekskulHeaderY, $it['y']);
                } elseif ($t === 'Ketidakhadiran' && $it['x'] < 160 && $it['y'] < 760) {
                    $ketidakhadiranY = $ketidakhadiranY === null ? $it['y'] : max($ketidakhadiranY, $it['y']);
                } elseif ($t === 'Catatan Wali Kelas' && $it['x'] >= 180 && $it['y'] < 760) {
                    $catWaliY = $catWaliY === null ? $it['y'] : max($catWaliY, $it['y']);
                } elseif (stripos($t, 'Tanggapan Orang Tua') !== false && $it['x'] < 350) {
                    $tanggapanY = $tanggapanY === null ? $it['y'] : max($tanggapanY, $it['y']);
                } elseif ($it['y'] < 650 && $it['y'] > 35 && (
                    $t === 'Orang Tua Murid'
                    || $t === 'Kepala Sekolah'
                    || $t === 'Wali Kelas'
                    || ($it['x'] >= 360 && preg_match('/,\s*\d{1,2}\s+[A-Za-z]+\s+\d{4}$/', $t))
                )) {
                    $footerSigY = $footerSigY === null ? $it['y'] : max($footerSigY, $it['y']);
                }
            }

            if ($ketidakhadiranY !== null) {
                $foundAttHeader = true;
                $labels = [];
                $values = [];
                foreach ($items as $it) {
                    if ($it['y'] < $ketidakhadiranY - 6 && $it['y'] > $ketidakhadiranY - 95 && $it['x'] < 185) {
                        $low = strtolower($it['t']);
                        if (str_contains($low, 'sakit') || str_contains($low, 'izin') || str_contains($low, 'tanpa')) {
                            $labels[] = $it;
                        } elseif (preg_match('/^:\s*(\d*)\s*hari/i', $it['t'], $hm)) {
                            $values[] = ['y' => $it['y'], 'val' => $hm[1] !== '' ? (int) $hm[1] : 0];
                        }
                    }
                }
                foreach ($labels as $lbl) {
                    $bestVal = null;
                    $bestDist = 6.0;
                    foreach ($values as $v) {
                        $dist = abs($v['y'] - $lbl['y']);
                        if ($dist < $bestDist) {
                            $bestDist = $dist;
                            $bestVal = $v['val'];
                        }
                    }
                    if ($bestVal !== null) {
                        $low = strtolower($lbl['t']);
                        if (str_contains($low, 'sakit')) {
                            $att['sakit'] = $bestVal;
                        } elseif (str_contains($low, 'izin')) {
                            $att['izin'] = $bestVal;
                        } elseif (str_contains($low, 'tanpa')) {
                            $att['alpa'] = $bestVal;
                        }
                    }
                }
            }

            if ($catWaliY !== null) {
                $foundCatHeader = true;
                $lowerBound = $tanggapanY !== null
                    ? $tanggapanY + 6
                    : ($footerSigY !== null ? $footerSigY + 12 : 45.0);

                $noteItems = array_values(array_filter(
                    $items,
                    static fn (array $it): bool => $it['x'] >= 188 && $it['y'] < $catWaliY - 6 && $it['y'] > $lowerBound
                ));
                usort($noteItems, static fn (array $a, array $b): int => $b['y'] <=> $a['y'] ?: $a['x'] <=> $b['x']);
                $joinedNote = trim((string) preg_replace('/\s+/', ' ', implode(' ', array_column($noteItems, 't'))));
                if ($joinedNote !== '') {
                    $catNoteParts[] = $joinedNote;
                }
            }

            $statusUpper = $tanggapanY ?? $catWaliY ?? $ketidakhadiranY;
            $statusLower = $footerSigY !== null ? $footerSigY + 12 : 45.0;
            if ($statusUpper !== null && $statusUpper > $statusLower) {
                $statusLines = array_values(array_filter(
                    $items,
                    static fn (array $it): bool => $it['x'] < 380 && $it['y'] < $statusUpper - 8 && $it['y'] > $statusLower
                ));
                usort($statusLines, static fn (array $a, array $b): int => $b['y'] <=> $a['y'] ?: $a['x'] <=> $b['x']);
                $joinedStatusArea = trim((string) preg_replace('/\s+/', ' ', implode(' ', array_column($statusLines, 't'))));
                if (preg_match('/(Naik\s+ke\s+kelas|Tinggal\s+di\s+kelas|Tidak\s+Lulus|Lulus\b)/i', $joinedStatusArea, $sm)) {
                    $matchedSt = strtolower($sm[1]);
                    $foundStatus = match (true) {
                        str_contains($matchedSt, 'tinggal') => 'tinggal',
                        str_contains($matchedSt, 'tidak lulus') => 'tidak_lulus',
                        str_contains($matchedSt, 'lulus') => 'lulus',
                        default => 'naik',
                    };
                }
            }

            if ($ekskulHeaderY !== null) {
                $minExY = $this->maxPdfYBelow($ekskulHeaderY, [$ketidakhadiranY, $catWaliY, $tanggapanY, $footerSigY], 35.0);
                $nameRows = array_values(array_filter(
                    $items,
                    static fn (array $it): bool => $it['x'] >= 45
                        && $it['x'] < 190
                        && $it['y'] < $ekskulHeaderY - 10
                        && $it['y'] > $minExY + 2
                        && ! in_array($it['t'], ['-', 'No', 'Ekstrakurikuler', 'Keterangan'], true)
                ));
                usort($nameRows, static fn (array $a, array $b): int => $b['y'] <=> $a['y']);

                $rowCount = count($nameRows);
                foreach ($nameRows as $idx => $rowAnchor) {
                    $upperY = $idx === 0
                        ? $ekskulHeaderY - 8
                        : ($nameRows[$idx - 1]['y'] + $rowAnchor['y']) / 2;
                    $lowerY = $idx < $rowCount - 1
                        ? ($rowAnchor['y'] + $nameRows[$idx + 1]['y']) / 2
                        : $minExY + 1;

                    $descItems = array_values(array_filter(
                        $items,
                        static fn (array $it): bool => $it['x'] >= 188 && $it['y'] <= $upperY && $it['y'] > $lowerY
                    ));
                    usort($descItems, static fn (array $a, array $b): int => $b['y'] <=> $a['y'] ?: $a['x'] <=> $b['x']);
                    $descText = trim((string) preg_replace('/\s+/', ' ', implode(' ', array_column($descItems, 't'))));

                    $exName = trim($rowAnchor['t']);
                    $exKey = strtolower($exName);
                    if ($exName === '' || isset($ekskulDedup[$exKey])) {
                        continue;
                    }
                    $ekskulDedup[$exKey] = true;

                    $exId = 'pdf-ex-'.substr(md5($exKey), 0, 12);
                    $tables['tabel_kelas_ekskul'][] = [
                        'id_kelas_ekskul' => $exId,
                        'nm_ekskul' => $exName,
                    ];

                    $lowerDesc = strtolower($descText);
                    $inferredPred = match (true) {
                        str_contains($lowerDesc, 'sangat baik') || str_contains($lowerDesc, 'sangat aktif') => 'Sangat Baik',
                        str_contains($lowerDesc, 'kurang aktif') || str_contains($lowerDesc, 'perlu bimbingan') || str_contains($lowerDesc, 'kurang') => 'Kurang',
                        str_contains($lowerDesc, 'cukup aktif') || str_contains($lowerDesc, 'cukup baik') => 'Cukup',
                        default => 'Baik',
                    };

                    $tables['tabel_nilai_ekstra'][] = [
                        'peserta_didik_id' => $pdId,
                        'id_kelas_ekskul' => $exId,
                        'nm_ekskul' => $exName,
                        'nilai_ekstra' => $inferredPred,
                        'deskripsi' => $descText,
                    ];
                }
            }
        }

        if ($foundStudentSection) {
            $tables['_pdf_ekskul_pd_ids'][$pdId] = true;
        }

        if ($foundAttHeader) {
            $tables['tabel_kehadiran'][] = [
                'peserta_didik_id' => $pdId,
                'sakit' => $att['sakit'],
                'izin' => $att['izin'],
                'alpa' => $att['alpa'],
                'explicit' => true,
            ];
        }

        if ($foundCatHeader) {
            $tables['tabel_cat_wali'][] = [
                'peserta_didik_id' => $pdId,
                'catatan' => trim(implode(' ', $catNoteParts)),
                'explicit' => true,
            ];
        }

        if ($foundStatus !== null) {
            $tables['tabel_kenaikan'][] = [
                'peserta_didik_id' => $pdId,
                'status' => $foundStatus,
                'explicit' => true,
            ];
        }
    }

    /**
     * Ekstrak capaian & uraian Kokurikuler siswa dari halaman PDF Rapor e-Rapor v2025.1.
     *
     * @param  array<int, array<int, array{x: float, y: float, t: string}>>  $pages
     * @param  array<string, mixed>  $tables
     */
    protected function extractPdfCocurricularFromPages(
        string $pdId,
        string $fase,
        string $grade,
        array $pages,
        array &$tables
    ): void {
        $canonicalDims = array_keys(KurnasCocurricularProject::GRADUATE_DIMENSIONS_2025);

        foreach ($pages as $items) {
            $kokuY = null;
            $ekskulY = null;
            $ketidakhadiranY = null;
            $catY = null;
            $tanggapanY = null;
            $footerSigY = null;

            foreach ($items as $it) {
                $t = $it['t'];
                if (strtolower($t) === 'kokurikuler' && $it['x'] >= 180 && $it['x'] <= 360 && $it['y'] < 760) {
                    $kokuY = $kokuY === null ? $it['y'] : max($kokuY, $it['y']);
                } elseif ($t === 'Ekstrakurikuler' && $it['x'] >= 45 && $it['x'] < 160 && $it['y'] < 760) {
                    $ekskulY = $ekskulY === null ? $it['y'] : max($ekskulY, $it['y']);
                } elseif ($t === 'Ketidakhadiran' && $it['x'] < 160 && $it['y'] < 760) {
                    $ketidakhadiranY = $ketidakhadiranY === null ? $it['y'] : max($ketidakhadiranY, $it['y']);
                } elseif ($t === 'Catatan Wali Kelas' && $it['x'] >= 180 && $it['y'] < 760) {
                    $catY = $catY === null ? $it['y'] : max($catY, $it['y']);
                } elseif (stripos($t, 'Tanggapan Orang Tua') !== false && $it['x'] < 350) {
                    $tanggapanY = $tanggapanY === null ? $it['y'] : max($tanggapanY, $it['y']);
                } elseif ($it['y'] < 650 && $it['y'] > 35 && in_array($t, ['Orang Tua Murid', 'Kepala Sekolah', 'Wali Kelas'], true)) {
                    $footerSigY = $footerSigY === null ? $it['y'] : max($footerSigY, $it['y']);
                }
            }

            if ($kokuY === null) {
                continue;
            }

            $tables['_pdf_koku_checked_pd_ids'][$pdId] = true;
            $minY = $this->maxPdfYBelow($kokuY, [$ekskulY, $ketidakhadiranY, $catY, $tanggapanY, $footerSigY], 35.0);

            $kokuItems = array_values(array_filter(
                $items,
                static fn (array $it): bool => $it['y'] < $kokuY - 12 && $it['y'] > $minY + 4
            ));
            usort($kokuItems, static fn (array $a, array $b): int => $b['y'] <=> $a['y'] ?: $a['x'] <=> $b['x']);
            $kokuText = trim((string) preg_replace('/\s+/', ' ', implode(' ', array_column($kokuItems, 't'))));

            if ($kokuText === '') {
                continue;
            }

            $activities = [];
            if (preg_match('/melalui\s+kegiatan\s+kokurikuler\s+([^\.]+)/i', $kokuText, $am)) {
                foreach (explode(',', $am[1]) as $actTitle) {
                    $cleanAct = trim($actTitle);
                    if ($cleanAct !== '') {
                        $activities[] = $cleanAct;
                    }
                }
            }

            $dimsMap = [];
            $subsMap = [];
            $predRank = ['Berkembang' => 1, 'Cakap' => 2, 'Mahir' => 3];

            if (preg_match_all('/Pada\s+dimensi\s+([^,]+),\s*ananda\s+(.+?)(?=(?:\.\s*Pada\s+dimensi|\.\s*$|$))/is', $kokuText, $dimMatches, PREG_SET_ORDER)) {
                foreach ($dimMatches as $dm) {
                    $rawDim = strtolower(trim($dm[1]));
                    $bodyDim = trim($dm[2]);
                    $canonicalDim = trim($dm[1]);

                    foreach ($canonicalDims as $cd) {
                        $cdLow = strtolower($cd);
                        if ($rawDim === $cdLow || (str_contains($rawDim, 'tuhan') && str_contains($cdLow, 'tuhan')) || str_contains($rawDim, $cdLow) || str_contains($cdLow, $rawDim)) {
                            $canonicalDim = $cd;
                            break;
                        }
                    }

                    $bestPred = 'Cakap';
                    $bestPredScore = 0;
                    if (preg_match_all('/(mahir|cakap|berkembang)\s+dalam\s+subdimensi\s+([^.]+)/is', $bodyDim, $subMatches, PREG_SET_ORDER)) {
                        foreach ($subMatches as $sm) {
                            $predTitle = ucfirst(strtolower(trim($sm[1])));
                            $rank = $predRank[$predTitle] ?? 2;
                            if ($rank > $bestPredScore) {
                                $bestPredScore = $rank;
                                $bestPred = $predTitle;
                            }
                            $subList = preg_split('/\s*,\s*(?:dan\s+)?|\s+dan\s+/i', trim($sm[2])) ?: [];
                            foreach ($subList as $subItem) {
                                $subClean = trim($subItem, " \t\n\r.,;");
                                if ($subClean !== '') {
                                    $subsMap[$canonicalDim][$subClean] = $predTitle;
                                }
                            }
                        }
                    }
                    $dimsMap[$canonicalDim] = $bestPred;
                }
            }

            $tables['tabel_pdf_kokurikuler'][] = [
                'peserta_didik_id' => $pdId,
                'grade' => $grade,
                'fase' => $fase,
                'activities' => $activities,
                'dims' => $dimsMap,
                'subs' => $subsMap,
                'text' => $kokuText,
            ];
        }
    }

    /**
     * Lengkapi tabel_nilaiakhir, tabel_deskripsi, dan klausa TP dari tabel Mata Pelajaran PDF resmi.
     *
     * @param  array<int, array<int, array{x: float, y: float, t: string}>>  $pages
     * @param  array<string, mixed>  $tables
     * @param  array<string, string>  $registeredMapels
     * @param  array<string, array<string, mixed>>  $clausesByGradeSubject
     */
    protected function extractPdfSubjectsFromPages(
        string $pdId,
        string $kelasName,
        string $kelasGrade,
        array $pages,
        array &$tables,
        array &$registeredMapels,
        array &$clausesByGradeSubject = [],
        array $pageBoxes = []
    ): void {
        $mapelNameById = [];
        foreach ($tables['tabel_mapel'] ?? [] as $m) {
            $mapelNameById[(string) ($m['mata_pelajaran_id'] ?? '')] = $this->normName((string) ($m['nm_mapel'] ?? $m['nama_mapel'] ?? ''));
        }

        $existingScoreMapels = [];
        foreach ($tables['tabel_nilaiakhir'] ?? [] as $sc) {
            if (($sc['peserta_didik_id'] ?? '') === $pdId) {
                $mNorm = $mapelNameById[(string) ($sc['mata_pelajaran_id'] ?? '')] ?? '';
                if ($mNorm !== '') {
                    $existingScoreMapels[$mNorm] = true;
                }
            }
        }

        $existingDescMapels = [];
        foreach ($tables['tabel_deskripsi'] ?? [] as $dc) {
            if (($dc['peserta_didik_id'] ?? '') === $pdId) {
                $mNorm = $mapelNameById[(string) ($dc['mata_pelajaran_id'] ?? '')] ?? '';
                if ($mNorm !== '') {
                    $existingDescMapels[$mNorm] = true;
                }
            }
        }

        foreach ($pages as $pageIdx => $items) {
            $mapelHeaderY = null;
            $kokuY = null;
            $ekskulY = null;
            $ketidakhadiranY = null;
            $catY = null;
            $tanggapanY = null;
            $footerSigY = null;

            foreach ($items as $it) {
                $t = $it['t'];
                if ($t === 'Mata Pelajaran' && $it['x'] >= 55 && $it['x'] <= 130) {
                    $mapelHeaderY = $mapelHeaderY === null ? $it['y'] : max($mapelHeaderY, $it['y']);
                } elseif (strtolower($t) === 'kokurikuler' && $it['x'] >= 180) {
                    $kokuY = $kokuY === null ? $it['y'] : max($kokuY, $it['y']);
                } elseif ($t === 'Ekstrakurikuler' && $it['x'] >= 45 && $it['x'] < 160) {
                    $ekskulY = $ekskulY === null ? $it['y'] : max($ekskulY, $it['y']);
                } elseif ($t === 'Ketidakhadiran' && $it['x'] < 160) {
                    $ketidakhadiranY = $ketidakhadiranY === null ? $it['y'] : max($ketidakhadiranY, $it['y']);
                } elseif ($t === 'Catatan Wali Kelas' && $it['x'] >= 180) {
                    $catY = $catY === null ? $it['y'] : max($catY, $it['y']);
                } elseif (stripos($t, 'Tanggapan Orang Tua') !== false && $it['x'] < 350) {
                    $tanggapanY = $tanggapanY === null ? $it['y'] : max($tanggapanY, $it['y']);
                } elseif ($it['y'] < 650 && $it['y'] > 35 && in_array($t, ['Orang Tua Murid', 'Kepala Sekolah', 'Wali Kelas'], true)) {
                    $footerSigY = $footerSigY === null ? $it['y'] : max($footerSigY, $it['y']);
                }
            }

            if ($mapelHeaderY === null) {
                continue;
            }

            $minY = $this->maxPdfYBelow($mapelHeaderY, [$kokuY, $ekskulY, $ketidakhadiranY, $catY, $tanggapanY, $footerSigY], 35.0);
            $scoreAnchors = array_values(array_filter(
                $items,
                static fn (array $it): bool => $it['x'] >= 170
                    && $it['x'] <= 224
                    && $it['y'] < $mapelHeaderY - 12
                    && $it['y'] > $minY + 4
                    && is_numeric(str_replace(',', '.', $it['t']))
            ));
            usort($scoreAnchors, static fn (array $a, array $b): int => $b['y'] <=> $a['y']);

            $anchorCount = count($scoreAnchors);
            $boxes = $pageBoxes[$pageIdx] ?? [];
            $rowBoxes = array_values(array_filter(
                $boxes,
                static fn (array $b): bool => ($b['x'] >= 210 && $b['x'] <= 260 && $b['w'] >= 200)
                    || ($b['x'] >= 45 && $b['x'] <= 90 && $b['w'] >= 80)
            ));

            // Hitung batas [lowerY, upperY] per baris: pakai kotak sel PDF (`re S`) jika ada,
            // dan lakukan koreksi batas klausul ("Mencapai Kompetensi...") jika kotak tidak tersedia.
            $rowRanges = [];
            for ($idx = 0; $idx < $anchorCount; $idx++) {
                $anchorY = $scoreAnchors[$idx]['y'];
                $matchedBox = null;
                foreach ($rowBoxes as $box) {
                    if ($anchorY >= $box['bottom'] - 0.5 && $anchorY <= $box['top'] + 0.5) {
                        if ($matchedBox === null || $box['x'] >= 210) {
                            $matchedBox = $box;
                        }
                    }
                }

                if ($matchedBox !== null) {
                    $rowRanges[$idx] = [
                        'upperY' => $matchedBox['top'] - 0.05,
                        'lowerY' => $matchedBox['bottom'] + 0.05,
                    ];
                } else {
                    $rowRanges[$idx] = [
                        'upperY' => $idx === 0
                            ? $mapelHeaderY - 10
                            : ($scoreAnchors[$idx - 1]['y'] + $anchorY) / 2,
                        'lowerY' => $idx < $anchorCount - 1
                            ? ($anchorY + $scoreAnchors[$idx + 1]['y']) / 2
                            : $minY + 2,
                    ];
                }
            }

            if (empty($rowBoxes) && $anchorCount > 1) {
                $descAll = array_values(array_filter(
                    $items,
                    static fn (array $it): bool => $it['x'] >= 225 && $it['y'] <= $mapelHeaderY - 10 && $it['y'] > $minY + 2
                ));
                for ($idx = 1; $idx < $anchorCount; $idx++) {
                    $prevAnchorY = $scoreAnchors[$idx - 1]['y'];
                    $currAnchorY = $scoreAnchors[$idx]['y'];
                    foreach ($descAll as $dl) {
                        if ($dl['y'] < $prevAnchorY && $dl['y'] > $currAnchorY
                            && preg_match('/^(?:Mencapai\s+Kompetensi|Menunjukkan\s+penguasaan)/i', $dl['t'])) {
                            $splitY = $dl['y'] + 0.1;
                            if ($splitY > $rowRanges[$idx]['upperY']) {
                                $rowRanges[$idx - 1]['lowerY'] = $splitY;
                                $rowRanges[$idx]['upperY'] = $splitY;
                            }
                            break;
                        }
                    }
                }
            }

            foreach ($scoreAnchors as $idx => $anchor) {
                $upperY = $rowRanges[$idx]['upperY'];
                $lowerY = $rowRanges[$idx]['lowerY'];

                $nameParts = array_values(array_filter(
                    $items,
                    static fn (array $it): bool => $it['x'] >= 50 && $it['x'] < 170 && $it['y'] <= $upperY && $it['y'] > $lowerY
                ));
                usort($nameParts, static fn (array $a, array $b): int => $b['y'] <=> $a['y'] ?: $a['x'] <=> $b['x']);
                $mapelName = trim((string) preg_replace('/\s+/', ' ', implode(' ', array_column($nameParts, 't'))));
                $mapelNorm = $this->normName($mapelName);
                if ($mapelNorm === '') {
                    continue;
                }

                $descParts = array_values(array_filter(
                    $items,
                    static fn (array $it): bool => $it['x'] >= 225 && $it['y'] <= $upperY && $it['y'] > $lowerY
                ));
                usort($descParts, static fn (array $a, array $b): int => $b['y'] <=> $a['y'] ?: $a['x'] <=> $b['x']);
                $descText = trim((string) preg_replace('/\s+/', ' ', implode(' ', array_column($descParts, 't'))));

                if (! isset($registeredMapels[$mapelNorm])) {
                    $mId = 'mapel-'.(count($registeredMapels) + 1);
                    $registeredMapels[$mapelNorm] = $mId;
                    $tables['tabel_mapel'][] = [
                        'mata_pelajaran_id' => $mId,
                        'nm_mapel' => $mapelName,
                    ];
                }
                $mId = $registeredMapels[$mapelNorm];
                $mapelNameById[$mId] = $mapelNorm;

                $scoreVal = (float) str_replace(',', '.', $anchor['t']);
                if ($scoreVal > 0 && ! isset($existingScoreMapels[$mapelNorm])) {
                    $tables['tabel_nilaiakhir'][] = [
                        'peserta_didik_id' => $pdId,
                        'mata_pelajaran_id' => $mId,
                        'nm_mapel' => $mapelName,
                        'nilai_peng' => $scoreVal,
                    ];
                    $existingScoreMapels[$mapelNorm] = true;
                }

                if ($descText !== '') {
                    if (! isset($existingDescMapels[$mapelNorm])) {
                        $tables['tabel_deskripsi'][] = [
                            'peserta_didik_id' => $pdId,
                            'mata_pelajaran_id' => $mId,
                            'nm_mapel' => $mapelName,
                            'deskripsi' => $descText,
                        ];
                        $existingDescMapels[$mapelNorm] = true;
                    }

                    if ($kelasGrade !== '') {
                        $bucketKey = $kelasGrade.'|'.$mapelNorm;
                        if (! isset($clausesByGradeSubject[$bucketKey])) {
                            $clausesByGradeSubject[$bucketKey] = [
                                'grade' => $kelasGrade,
                                'fase' => $kelasGrade === 'X' ? 'E' : 'F',
                                'mapel' => $mapelName,
                                'kelas_names' => [],
                                'descriptions' => [],
                            ];
                        }
                        if ($kelasName !== '') {
                            $clausesByGradeSubject[$bucketKey]['kelas_names'][$kelasName] = true;
                        }
                        $clausesByGradeSubject[$bucketKey]['descriptions'][$descText] = true;
                    }
                }
            }
        }
    }

    /**
     * Ambil koordinat Y tertinggi dari pembatas seksi yang berada tepat di bawah header saat ini.
     *
     * @param  array<int, ?float>  $candidates
     */
    protected function maxPdfYBelow(float $headerY, array $candidates, float $default): float
    {
        $valid = array_values(array_filter(
            $candidates,
            static fn (?float $y): bool => $y !== null && $y > $default && $y < ($headerY - 2.0)
        ));

        return ! empty($valid) ? max($valid) : $default;
    }

    /**
     * Daftarkan atau temukan ID siswa konsisten pada batch tabel aktif ($tables['tabel_siswa']).
     *
     * @param  array<string, mixed>  $tables
     * @param  array<string, string>  $seenStudents
     */
    protected function registerBatchStudentIntoTables(
        string $name,
        string $nis,
        string $nisn,
        array &$tables,
        array &$seenStudents
    ): string {
        $nisnClean = $nisn === '-' ? '' : trim($nisn);
        $nisClean = $nis === '-' ? '' : trim($nis);
        $nameClean = trim($name);

        $pdId = null;
        if ($nisnClean !== '' && isset($seenStudents['nisn:'.$nisnClean])) {
            $pdId = $seenStudents['nisn:'.$nisnClean];
        } elseif ($nisClean !== '' && isset($seenStudents['nis:'.$nisClean])) {
            $pdId = $seenStudents['nis:'.$nisClean];
        } elseif ($nisnClean === '' && $nisClean === '' && $nameClean !== '' && isset($seenStudents['name:'.$this->normName($nameClean)])) {
            $pdId = $seenStudents['name:'.$this->normName($nameClean)];
        } else {
            $pdId = 'erapor-siswa-'.(count($seenStudents) + 1);
        }

        if ($nisnClean !== '') {
            $seenStudents['nisn:'.$nisnClean] = $pdId;
        }
        if ($nisClean !== '') {
            $seenStudents['nis:'.$nisClean] = $pdId;
        }
        if ($nisnClean === '' && $nisClean === '' && $nameClean !== '') {
            $seenStudents['name:'.$this->normName($nameClean)] = $pdId;
        }

        if (! isset($tables['_batch_pd_ids'][$pdId])) {
            $tables['_batch_pd_ids'][$pdId] = true;
            $tables['tabel_siswa'][] = [
                'peserta_didik_id' => $pdId,
                'nisn' => $nisnClean,
                'nis' => $nisClean,
                'nm_siswa' => $nameClean,
            ];
        }

        return $pdId;
    }

    /**
     * Ambil daftar siswa otoritatif (Nama Siswa, NIS, NISN) dari /data_siswa menggunakan DOMDocument.
     *
     * @param  array<string, string>  $cookies
     * @param  array<string, mixed>  $tables
     * @param  array<string, string>  $seenStudents
     */
    protected function fetchV2025StudentsIntoTables(
        string $baseUrl,
        array &$cookies,
        array &$tables,
        array &$seenStudents
    ): void {
        $resp = $this->requestWithCookies('GET', "{$baseUrl}/data_siswa", $cookies, [], [], 60);
        $this->mergeCookies($cookies, $resp);

        if (! $resp->successful() || stripos($resp->body(), '<table') === false) {
            return;
        }

        $dom = new \DOMDocument;
        $prevUseErrors = libxml_use_internal_errors(true);
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$resp->body());
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        $xpath = new \DOMXPath($dom);
        $rows = $xpath->query('//table//tbody/tr');
        if (! $rows || $rows->length === 0) {
            return;
        }

        foreach ($rows as $tr) {
            $cols = [];
            foreach ($tr->childNodes as $child) {
                if ($child instanceof \DOMElement && strtolower($child->tagName) === 'td') {
                    $cols[] = trim((string) preg_replace('/\s+/', ' ', html_entity_decode($child->textContent, ENT_QUOTES, 'UTF-8')));
                }
            }
            if (count($cols) < 4) {
                continue;
            }

            $name = $cols[1];
            $nis = $cols[2] === '-' ? '' : $cols[2];
            $nisn = $cols[3] === '-' ? '' : $cols[3];
            if ($name === '') {
                continue;
            }

            $studentKey = $nisn !== ''
                ? 'nisn:'.$nisn
                : ($nis !== '' ? 'nis:'.$nis : 'name:'.$this->normName($name));

            if (! isset($seenStudents[$studentKey])) {
                $pdId = 'erapor-siswa-'.(count($seenStudents) + 1);
                $seenStudents[$studentKey] = $pdId;
                $tables['tabel_siswa'][] = [
                    'peserta_didik_id' => $pdId,
                    'nisn' => $nisn,
                    'nis' => $nis,
                    'nm_siswa' => $name,
                ];
            }
        }
    }

    /**
     * Ambil Kepala Sekolah (/data_sekolah) serta Tempat & Tanggal Rapor (/tanggal_rapor) dari e-Rapor v2025.1.
     *
     * @param  array<string, string>  $cookies
     * @param  array<string, mixed>  $tables
     */
    protected function fetchV2025SchoolAndReportMeta(
        string $baseUrl,
        array &$cookies,
        string $semester,
        array &$tables
    ): void {
        $sekResp = $this->requestWithCookies('GET', "{$baseUrl}/data_sekolah", $cookies);
        $this->mergeCookies($cookies, $sekResp);
        if ($sekResp->successful() && trim($sekResp->body()) !== '') {
            $sekText = trim((string) preg_replace('/\s+/', ' ', strip_tags($sekResp->body())));
            if (preg_match('/Nama\s+Kepala\s+Sekolah\s+(.+?)\s+NIP\.?\s*Kepala\s+Sekolah\s+([0-9.\s]+)/i', $sekText, $m)) {
                $ksName = trim($m[1]);
                $ksNip = trim((string) preg_replace('/\s+/', '', $m[2]));
                if ($ksName !== '') {
                    $tables['_meta']['headmaster_name'] = $ksName;
                }
                if ($ksNip !== '' && ! preg_match('/^x+$/i', $ksNip)) {
                    $tables['_meta']['headmaster_nip'] = $ksNip;
                }
            }
        }

        $tglResp = $this->requestWithCookies('GET', "{$baseUrl}/tanggal_rapor", $cookies);
        $this->mergeCookies($cookies, $tglResp);
        if ($tglResp->successful() && trim($tglResp->body()) !== '') {
            $tglText = trim((string) preg_replace('/\s+/', ' ', strip_tags($tglResp->body())));
            $semPattern = $semester !== '' ? preg_quote($semester, '/') : '\d{5}';
            if (preg_match('/Tanggal\s+Rapor\s*:\s*(\d{2}-\d{2}-\d{4})\s+Tempat\s*:\s*(.+?)\s+Semester\s+Ke\s*:/i', $tglText, $tm)
                || preg_match('/'.$semPattern.'.*?Tanggal\s+Rapor\s*:\s*(\d{2}-\d{2}-\d{4})\s+Tempat\s*:\s*(.+?)\s+Semester/i', $tglText, $tm)) {
                $parts = explode('-', trim($tm[1]));
                if (count($parts) === 3) {
                    $tables['_meta']['report_date'] = "{$parts[2]}-{$parts[1]}-{$parts[0]}";
                }
                $place = trim($tm[2]);
                if ($place !== '') {
                    $tables['_meta']['report_place'] = $place;
                }
            }
        }
    }

    /**
     * Ambil daftar Tema & Kegiatan Kokurikuler 2025 beserta Dimensi Profil Lulusan (/data_kokurikuler & /buka_kegiatanko).
     *
     * @param  array<string, string>  $cookies
     * @param  array<string, mixed>  $tables
     */
    protected function fetchV2025CocurricularSetup(string $baseUrl, array &$cookies, array &$tables): void
    {
        $pageResp = $this->requestWithCookies('GET', "{$baseUrl}/data_kokurikuler", $cookies);
        $this->mergeCookies($cookies, $pageResp);

        if (! $pageResp->successful()) {
            return;
        }

        $themes = $this->parseSelectOptions($pageResp->body(), 'tema');
        $phases = $this->parseSelectOptions($pageResp->body(), 'fase');
        if (empty($themes)) {
            return;
        }

        $tables['_meta']['cocurricular_themes'] = array_values($themes);
        if (empty($phases)) {
            $phases = ['E' => 'E', 'F' => 'F'];
        }

        $canonicalDims = array_keys(KurnasCocurricularProject::GRADUATE_DIMENSIONS_2025);
        $addedKeys = [];
        $cookieHeader = $this->buildCookieHeader($cookies);

        $tasks = [];
        foreach ($themes as $themeUuid => $themeTitle) {
            foreach (array_keys($phases) as $faseCode) {
                $tasks[] = [
                    'key' => $themeUuid.'|'.$faseCode,
                    'tema' => (string) $themeUuid,
                    'fase' => (string) $faseCode,
                    'texttema' => (string) $themeTitle,
                ];
            }
        }

        foreach (array_chunk($tasks, 4) as $taskChunk) {
            $responses = Http::pool(function ($pool) use ($taskChunk, $baseUrl, $cookieHeader): void {
                foreach ($taskChunk as $task) {
                    $pool->as($task['key'])
                        ->connectTimeout(25)
                        ->timeout(25)
                        ->withoutVerifying()
                        ->withHeaders([
                            'Cookie' => $cookieHeader,
                            'X-Requested-With' => 'XMLHttpRequest',
                            'Referer' => "{$baseUrl}/data_kokurikuler",
                        ])
                        ->asForm()
                        ->post("{$baseUrl}/buka_kegiatanko", [
                            'tema' => $task['tema'],
                            'fase' => $task['fase'],
                            'texttema' => $task['texttema'],
                        ]);
                }
            });

            foreach ($taskChunk as $task) {
                $actResp = $responses[$task['key']] ?? null;
                if (! ($actResp instanceof Response) || ! $actResp->successful()) {
                    $actResp = $this->requestWithCookies(
                        'POST',
                        "{$baseUrl}/buka_kegiatanko",
                        $cookies,
                        [
                            'tema' => $task['tema'],
                            'fase' => $task['fase'],
                            'texttema' => $task['texttema'],
                        ],
                        [
                            'X-Requested-With' => 'XMLHttpRequest',
                            'Referer' => "{$baseUrl}/data_kokurikuler",
                        ]
                    );
                }
                if ($actResp instanceof Response) {
                    $this->mergeCookies($cookies, $actResp);
                }

                if (! ($actResp instanceof Response) || ! $actResp->successful() || stripos($actResp->body(), '<tbody') === false) {
                    continue;
                }

                $faseCode = $task['fase'];
                $themeTitle = $task['texttema'];
                $dom = new \DOMDocument;
                $prevUseErrors = libxml_use_internal_errors(true);
                @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$actResp->body());
                libxml_clear_errors();
                libxml_use_internal_errors($prevUseErrors);

                $xpath = new \DOMXPath($dom);
                $rows = $xpath->query('//tbody/tr');
                if (! $rows) {
                    continue;
                }

                foreach ($rows as $tr) {
                    $cols = [];
                    foreach ($tr->childNodes as $td) {
                        if ($td instanceof \DOMElement && strtolower($td->tagName) === 'td') {
                            $cols[] = trim((string) preg_replace('/\s+/', ' ', html_entity_decode($td->textContent, ENT_QUOTES, 'UTF-8')));
                        }
                    }
                    if (count($cols) < 4) {
                        continue;
                    }

                    $judul = trim($cols[1]);
                    $tujuan = trim($cols[2]);
                    $rawProfil = strtolower($cols[3]);
                    if ($judul === '') {
                        continue;
                    }

                    $dedupeKey = strtolower($judul.'|'.$faseCode);
                    if (isset($addedKeys[$dedupeKey])) {
                        continue;
                    }
                    $addedKeys[$dedupeKey] = true;

                    $matchedDims = [];
                    foreach ($canonicalDims as $dimName) {
                        if (str_contains($rawProfil, strtolower($dimName))) {
                            $matchedDims[] = $dimName;
                        }
                    }

                    $faseUpper = strtoupper($faseCode);
                    $targetGrades = $faseUpper === 'E' ? ['X'] : ['XI', 'XII'];
                    foreach ($targetGrades as $targetGrade) {
                        $tables['kegiatan_kokurikuler'][] = [
                            'id_kokurikuler' => 'v2025-ko-'.(count($tables['kegiatan_kokurikuler']) + 1),
                            'nama_kegiatan' => $judul,
                            'tema' => $themeTitle,
                            'fase' => $faseCode,
                            'grade' => $targetGrade,
                            'deskripsi' => $tujuan,
                            'target_dimensions' => ! empty($matchedDims) ? $matchedDims : ['Kemandirian', 'Penalaran Kritis'],
                        ];
                    }
                }
            }
        }
    }

    /**
     * Ambil struktur kelompok mapel dan urutan rapor resmi dari /map_mapel + POST /listmapping.
     *
     * @param  array<string, string>  $cookies
     * @param  array<string, mixed>  $tables
     */
    protected function fetchV2025SubjectMapping(string $baseUrl, array &$cookies, array &$tables): void
    {
        $pageResp = $this->requestWithCookies('GET', "{$baseUrl}/map_mapel", $cookies);
        $this->mergeCookies($cookies, $pageResp);
        if (! $pageResp->successful()) {
            return;
        }

        $kurOptions = $this->parseSelectOptions($pageResp->body(), 'kurikulum');
        $kurId = (string) (array_key_first($kurOptions) ?? '');
        if ($kurId === '') {
            return;
        }

        $mappings = [];
        foreach (['10', '11', '12'] as $tingkat) {
            $resp = $this->requestWithCookies(
                'POST',
                "{$baseUrl}/listmapping",
                $cookies,
                ['kur' => $kurId, 'tingkat' => $tingkat],
                [
                    'X-Requested-With' => 'XMLHttpRequest',
                    'Referer' => "{$baseUrl}/map_mapel",
                ]
            );
            $this->mergeCookies($cookies, $resp);

            if (! $resp->successful() || stripos($resp->body(), '<tr') === false) {
                continue;
            }

            if (! preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $resp->body(), $trMatches)) {
                continue;
            }

            foreach (array_slice($trMatches[1], 1) as $tr) {
                if (! preg_match_all('/<t[dh][^>]*>(.*?)<\/t[dh]>/is', $tr, $tdMatches) || count($tdMatches[1]) < 5) {
                    continue;
                }
                $name = trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($tdMatches[1][1]), ENT_QUOTES, 'UTF-8')));
                if ($name === '') {
                    continue;
                }

                $selectedGroup = '';
                if (preg_match('/<option[^>]*selected[^>]*>(.*?)<\/option>/is', $tdMatches[1][3], $selMatch)) {
                    $selectedGroup = trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($selMatch[1]), ENT_QUOTES, 'UTF-8')));
                }

                $orderNum = 99;
                if (preg_match('/value=["\'](\d+)["\']/i', $tdMatches[1][4], $ordMatch)) {
                    $orderNum = (int) $ordMatch[1];
                }

                $groupType = match (true) {
                    stripos($selectedGroup, 'muatan lokal') !== false => 'C',
                    stripos($selectedGroup, 'pilihan') !== false => 'B',
                    default => 'A',
                };

                $norm = $this->normName($name);
                // Prioritaskan kelompok A (Wajib) bila mapel wajib di kelas X dan pilihan di kelas XI/XII, atau simpan order terakhir
                if (! isset($mappings[$norm])) {
                    $mappings[$norm] = [
                        'name' => $name,
                        'group_type' => $groupType,
                        'order_number' => $orderNum,
                    ];
                } elseif ($groupType === 'B' && $tingkat === '12') {
                    // Informatika pada kelas X Wajib (A) tetap diurutkan rapi; Fisika/Kimia/Biologi/Ekonomi/Sosiologi/Geografi di SMA Merdeka masuk kelompok B
                    if (in_array($norm, ['fisika', 'kimia', 'biologi', 'ekonomi', 'sosiologi', 'geografi', 'informatika', 'prakarya dan kewirausahaan'], true)) {
                        $mappings[$norm]['group_type'] = 'B';
                        $mappings[$norm]['order_number'] = $orderNum;
                    }
                }
            }
        }

        $tables['_subject_mappings'] = array_values($mappings);
    }

    /**
     * Ambil daftar kelas aktif (> 0 Data) pada /status_penilaian menggunakan Http::pool.
     *
     * @param  array<string, string>  $cookies
     * @param  array<string, string>  $kelasOptions
     * @return array<string, string>
     */
    protected function fetchV2025ActiveClassesStatus(
        string $baseUrl,
        array &$cookies,
        array $kelasOptions,
        string $semester,
        bool &$statusReachable
    ): array {
        if (empty($kelasOptions)) {
            return [];
        }

        $cookieHeader = $this->buildCookieHeader($cookies);
        $classesWithDescriptions = [];
        $targetSmt = $semester !== '' ? $semester : '20261';

        foreach (array_chunk(array_keys($kelasOptions), 4) as $uuidChunk) {
            $statusResponses = Http::pool(function ($pool) use ($uuidChunk, $baseUrl, $targetSmt, $cookieHeader): void {
                foreach ($uuidChunk as $uuid) {
                    $pool->as((string) $uuid)
                        ->connectTimeout(25)
                        ->timeout(25)
                        ->withoutVerifying()
                        ->withHeaders([
                            'Cookie' => $cookieHeader,
                            'X-Requested-With' => 'XMLHttpRequest',
                            'Referer' => "{$baseUrl}/status_penilaian",
                        ])
                        ->asForm()
                        ->post("{$baseUrl}/liststatusnilai_kelas", [
                            'kls' => $uuid,
                            'smtke' => $targetSmt,
                        ]);
                }
            });

            foreach ($uuidChunk as $uuid) {
                $resp = $statusResponses[(string) $uuid] ?? null;
                if (! ($resp instanceof Response) || ! $resp->successful()) {
                    $resp = $this->requestWithCookies(
                        'POST',
                        "{$baseUrl}/liststatusnilai_kelas",
                        $cookies,
                        ['kls' => $uuid, 'smtke' => $targetSmt],
                        [
                            'X-Requested-With' => 'XMLHttpRequest',
                            'Referer' => "{$baseUrl}/status_penilaian",
                        ],
                        25
                    );
                }
                if (! ($resp instanceof Response) || ! $resp->successful()) {
                    continue;
                }
                $body = $resp->body();
                if (stripos($body, 'Nama Mapel') !== false || stripos($body, 'Data') !== false) {
                    $statusReachable = true;
                }
                if (preg_match('/[1-9]\d*\s+Data/i', $body)) {
                    $classesWithDescriptions[(string) $uuid] = $kelasOptions[(string) $uuid] ?? (string) $uuid;
                }
            }
        }

        return $classesWithDescriptions;
    }

    /**
     * Ambil Deskripsi Capaian Kompetensi & ekstrak Tujuan Pembelajaran (TP) resmi per kelas dari
     * /status_penilaian -> /liststatusnilai_kelas -> /list_perkemb_rapor -> /cek_fulldeskripsirapor6smt.
     *
     * @param  array<string, string>  $cookies
     * @param  array<string, string>  $kelasOptions
     * @param  array<string, mixed>  $tables
     * @param  array<string, string>  $seenStudents
     * @return array<string, string> Daftar [uuid => nama_kelas] yang memiliki Nilai/Deskripsi > 0 Data
     */
    protected function fetchV2025DescriptionsAndLearningGoals(
        string $baseUrl,
        array &$cookies,
        array $kelasOptions,
        string $semester,
        array &$tables,
        array &$seenStudents
    ): array {
        $statusReachable = ! empty($tables['_status_penilaian_ok']);
        $classesWithDescriptions = $this->fetchV2025ActiveClassesStatus(
            $baseUrl,
            $cookies,
            $kelasOptions,
            $semester,
            $statusReachable
        );
        $tables['_status_penilaian_ok'] = $statusReachable;

        if (empty($classesWithDescriptions)) {
            return [];
        }

        $clausesByGradeAndSubject = [];
        $this->fetchV2025DescriptionsAndGoalsForClasses(
            $baseUrl,
            $cookies,
            $classesWithDescriptions,
            $semester,
            $tables,
            $seenStudents,
            $clausesByGradeAndSubject
        );

        return $classesWithDescriptions;
    }

    /**
     * Ambil daftar siswa + deskripsi penuh 6-semester secara paralel untuk subset kelas tertentu.
     *
     * @param  array<string, string>  $cookies
     * @param  array<string, string>  $targetClasses
     * @param  array<string, mixed>  $tables
     * @param  array<string, string>  $seenStudents
     * @param  array<string, array<string, mixed>>  $clausesByGradeAndSubject
     */
    protected function fetchV2025DescriptionsAndGoalsForClasses(
        string $baseUrl,
        array &$cookies,
        array $targetClasses,
        string $semester,
        array &$tables,
        array &$seenStudents,
        array &$clausesByGradeAndSubject
    ): void {
        if (empty($targetClasses)) {
            return;
        }

        $cookieHeader = $this->buildCookieHeader($cookies);
        $targetSmt = $semester !== '' ? $semester : '20261';
        $descTasks = [];

        foreach (array_chunk($targetClasses, 4, true) as $classChunk) {
            $listResponses = Http::pool(function ($pool) use ($classChunk, $baseUrl, $targetSmt, $cookieHeader): void {
                foreach ($classChunk as $kelasUuid => $kelasName) {
                    $pool->as((string) $kelasUuid)
                        ->connectTimeout(25)
                        ->timeout(30)
                        ->withoutVerifying()
                        ->withHeaders([
                            'Cookie' => $cookieHeader,
                            'X-Requested-With' => 'XMLHttpRequest',
                            'Referer' => "{$baseUrl}/ketuntasan_rapor",
                        ])
                        ->asForm()
                        ->post("{$baseUrl}/list_perkemb_rapor", [
                            'kls' => $kelasUuid,
                            'smtke' => $targetSmt,
                        ]);
                }
            });

            foreach ($classChunk as $kelasUuid => $kelasName) {
                $listResp = $listResponses[(string) $kelasUuid] ?? null;
                if (! ($listResp instanceof Response) || ! $listResp->successful()) {
                    $listResp = $this->requestWithCookies(
                        'POST',
                        "{$baseUrl}/list_perkemb_rapor",
                        $cookies,
                        ['kls' => $kelasUuid, 'smtke' => $targetSmt],
                        [
                            'X-Requested-With' => 'XMLHttpRequest',
                            'Referer' => "{$baseUrl}/ketuntasan_rapor",
                        ],
                        30
                    );
                }
                if ($listResp instanceof Response) {
                    $this->mergeCookies($cookies, $listResp);
                }

                if (! ($listResp instanceof Response) || ! $listResp->successful() || stripos($listResp->body(), 'cek_riwayatdeskripsi') === false) {
                    continue;
                }

                if (preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $listResp->body(), $trMatches)) {
                    foreach ($trMatches[1] as $tr) {
                        if (! preg_match('/cek_riwayatdeskripsi\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*\)/i', $tr, $fnMatch)) {
                            continue;
                        }
                        if (! preg_match_all('/<t[dh][^>]*>(.*?)<\/t[dh]>/is', $tr, $tdMatches) || count($tdMatches[1]) < 5) {
                            continue;
                        }

                        $name = trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($tdMatches[1][1]), ENT_QUOTES, 'UTF-8')));
                        $nisn = trim(strip_tags($tdMatches[1][2]));
                        $nis = trim(strip_tags($tdMatches[1][3]));
                        $nisn = $nisn === '-' ? '' : $nisn;
                        $nis = $nis === '-' ? '' : $nis;

                        $studentKey = $nisn !== ''
                            ? 'nisn:'.$nisn
                            : ($nis !== '' ? 'nis:'.$nis : 'name:'.$this->normName($name));

                        if (! isset($seenStudents[$studentKey])) {
                            $pdId = 'erapor-siswa-'.(count($seenStudents) + 1);
                            $seenStudents[$studentKey] = $pdId;
                        }
                        $pdId = $seenStudents[$studentKey];
                        $tables['tabel_siswa'][] = [
                            'peserta_didik_id' => $pdId,
                            'nisn' => $nisn,
                            'nis' => $nis,
                            'nm_siswa' => $name,
                        ];

                        $descTasks[] = [
                            'local_pd_id' => $pdId,
                            'kelas_name' => $kelasName,
                            'pdid' => $fnMatch[1],
                            'tkt' => $fnMatch[2],
                            'smtke' => $fnMatch[3],
                        ];
                    }
                }
            }
        }

        if (empty($descTasks)) {
            return;
        }

        $cookieHeader = $this->buildCookieHeader($cookies);
        $semOddEven = ($semester !== '' && str_ends_with($semester, '2')) ? 2 : 1;

        foreach (array_chunk($descTasks, 4) as $chunk) {
            $modalResponses = Http::pool(function ($pool) use ($chunk, $baseUrl, $cookieHeader): void {
                foreach ($chunk as $idx => $task) {
                    $pool->as((string) $idx)
                        ->connectTimeout(25)
                        ->timeout(25)
                        ->withoutVerifying()
                        ->withHeaders([
                            'Cookie' => $cookieHeader,
                            'X-Requested-With' => 'XMLHttpRequest',
                            'Referer' => "{$baseUrl}/ketuntasan_rapor",
                        ])
                        ->asForm()
                        ->post("{$baseUrl}/cek_fulldeskripsirapor6smt", [
                            'pdid' => $task['pdid'],
                            'tkt' => $task['tkt'],
                            'smtke' => $task['smtke'],
                        ]);
                }
            });

            foreach ($chunk as $idx => $task) {
                $resp = $modalResponses[(string) $idx] ?? null;
                if (! ($resp instanceof Response) || ! $resp->successful() || stripos($resp->body(), '<tbody') === false) {
                    $resp = $this->requestWithCookies(
                        'POST',
                        "{$baseUrl}/cek_fulldeskripsirapor6smt",
                        $cookies,
                        [
                            'pdid' => $task['pdid'],
                            'tkt' => $task['tkt'],
                            'smtke' => $task['smtke'],
                        ],
                        [
                            'X-Requested-With' => 'XMLHttpRequest',
                            'Referer' => "{$baseUrl}/ketuntasan_rapor",
                        ],
                        25
                    );
                }

                if (! ($resp instanceof Response) || ! $resp->successful() || stripos($resp->body(), '<tbody') === false) {
                    continue;
                }

                $tktNum = (int) $task['tkt'];
                $gradeLabel = match ($tktNum) {
                    12 => 'XII',
                    11 => 'XI',
                    default => 'X',
                };
                $preferredColIdx = 1 + (($tktNum >= 10 && $tktNum <= 12) ? (($tktNum - 10) * 2 + $semOddEven) : 1);

                $dom = new \DOMDocument;
                $prevUseErrors = libxml_use_internal_errors(true);
                @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$resp->body());
                libxml_clear_errors();
                libxml_use_internal_errors($prevUseErrors);

                $xpath = new \DOMXPath($dom);
                $rows = $xpath->query('//tbody/tr');
                if (! $rows) {
                    continue;
                }

                foreach ($rows as $tr) {
                    $tds = [];
                    foreach ($tr->childNodes as $td) {
                        if ($td instanceof \DOMElement && strtolower($td->tagName) === 'td') {
                            $tds[] = trim((string) preg_replace('/\s+/', ' ', html_entity_decode($td->textContent, ENT_QUOTES, 'UTF-8')));
                        }
                    }
                    if (count($tds) < 4) {
                        continue;
                    }

                    $mapelName = trim($tds[1]);
                    if ($mapelName === '') {
                        continue;
                    }

                    $descText = trim((string) ($tds[$preferredColIdx] ?? ''));
                    if ($descText === '') {
                        for ($c = count($tds) - 1; $c >= 2; $c--) {
                            if (trim($tds[$c]) !== '') {
                                $descText = trim($tds[$c]);
                                break;
                            }
                        }
                    }

                    if ($descText === '') {
                        continue;
                    }

                    $tables['tabel_deskripsi'][] = [
                        'peserta_didik_id' => $task['local_pd_id'],
                        'mata_pelajaran_id' => '',
                        'nm_mapel' => $mapelName,
                        'deskripsi' => $descText,
                    ];

                    $bucketKey = $gradeLabel.'|'.$this->normName($mapelName);
                    if (! isset($clausesByGradeAndSubject[$bucketKey])) {
                        $clausesByGradeAndSubject[$bucketKey] = [
                            'grade' => $gradeLabel,
                            'fase' => $gradeLabel === 'X' ? 'E' : 'F',
                            'mapel' => $mapelName,
                            'kelas_names' => [],
                            'descriptions' => [],
                        ];
                    }
                    $clausesByGradeAndSubject[$bucketKey]['kelas_names'][$task['kelas_name']] = true;
                    $clausesByGradeAndSubject[$bucketKey]['descriptions'][$descText] = true;
                }
            }
        }

        foreach ($clausesByGradeAndSubject as $bucket) {
            $tpList = $this->reconstructLearningGoalsFromDescriptions(array_keys($bucket['descriptions']));
            foreach ($tpList as $idx => $tpText) {
                $tables['tabel_tp'][] = [
                    'grade' => $bucket['grade'],
                    'fase' => $bucket['fase'],
                    'nm_mapel' => $bucket['mapel'],
                    'kelas_names' => array_keys($bucket['kelas_names']),
                    'code' => 'TP '.($idx + 1),
                    'description' => $tpText,
                ];
            }
        }
    }

    /**
     * Rekonstruksi daftar TP individual secara presisi dari variasi kalimat deskripsi siswa e-Rapor 2025
     * menggunakan iterasi peeling klausa terpendek agar koma internal di dalam satu TP tetap utuh.
     *
     * @param  array<int, string>  $descriptions
     * @return array<int, string>
     */
    protected function reconstructLearningGoalsFromDescriptions(array $descriptions): array
    {
        $clauses = [];
        $fullJoinedOrder = '';

        foreach (array_unique($descriptions) as $desc) {
            $clean = trim((string) preg_replace('/\s+/', ' ', $desc));
            $parsed = $this->splitDescriptionIntoOptimalAndImprovement($clean);

            foreach ([$parsed['optimal'], $parsed['improvement']] as $part) {
                $part = trim($part, " \t\n\r\0\x0B.");
                if ($part !== '') {
                    $clauses[$part] = mb_strlen($part);
                }
            }

            if ($parsed['improvement'] === '' && mb_strlen($parsed['optimal']) > mb_strlen($fullJoinedOrder)) {
                $fullJoinedOrder = $parsed['optimal'];
            }
        }

        if (empty($clauses)) {
            return [];
        }

        asort($clauses, SORT_NUMERIC);
        $atoms = [];

        foreach (array_keys($clauses) as $clause) {
            $remainder = $clause;
            $changed = true;

            while ($changed && $remainder !== '') {
                $changed = false;
                foreach ($atoms as $atom) {
                    if ($remainder === $atom) {
                        $remainder = '';
                        $changed = true;
                        break;
                    }
                    if (str_starts_with($remainder, $atom.', ')) {
                        $remainder = trim(substr($remainder, strlen($atom.', ')));
                        $changed = true;
                        break;
                    }
                    if (str_ends_with($remainder, ', '.$atom)) {
                        $remainder = trim(substr($remainder, 0, -strlen(', '.$atom)));
                        $changed = true;
                        break;
                    }
                    $middleToken = ', '.$atom.', ';
                    if (str_contains($remainder, $middleToken)) {
                        $remainder = trim(str_replace($middleToken, ', ', $remainder), ', ');
                        $changed = true;
                        break;
                    }
                }
            }

            if ($remainder !== '' && mb_strlen($remainder) >= 5 && ! in_array($remainder, $atoms, true)) {
                $atoms[] = $remainder;
            }
        }

        // Pecah sisa klausa gabungan hanya bila diawali koma + kata kerja operasional umum Indonesia (jika tidak ada contoh siswa tunggal)
        $finalAtoms = [];
        $verbPattern = '/,\s+(?=(?:memahami|mengembangkan|menerapkan|menganalisis|mengevaluasi|menjelaskan|mengidentifikasi|mengidentifikasikan|menentukan|menyelesaikan|menggunakan|membuat|merancang|menghitung|membaca|menulis|mengolah|menyajikan|membandingkan|mengklasifikasikan|menunjukkan|mendeskripsikan|menelaah|menyimpulkan|melakukan|mempraktikkan|memecahkan|merumuskan|menilai|menciptakan|mengomunikasikan|menguasai|mengetahui|berkomunikasi|mengenal|membedakan|menghubungkan|mengeksplorasi|berperilaku|membiasakan|menghayati|menjalankan|memiliki|menyusun|merangkai|mengaitkan|mengimplementasikan|menginterpretasikan|membuktikan|memeriksa|menguji|mempresentasikan|mengamati|mengukur|menjaga|merawat|mengelola|melafalkan|menghafal|menterjemahkan|mengartikan|menghasilkan|menggambarkan)\b)/iu';
        foreach ($atoms as $atom) {
            if (count($atoms) === 1 && substr_count($atom, ',') >= 1 && preg_match($verbPattern, $atom)) {
                $parts = preg_split($verbPattern, $atom);
                if (is_array($parts)) {
                    foreach ($parts as $p) {
                        $trimmed = trim($p, " \t\n\r\0\x0B.,");
                        if ($trimmed !== '' && ! in_array($trimmed, $finalAtoms, true)) {
                            $finalAtoms[] = $trimmed;
                        }
                    }

                    continue;
                }
            }

            if (! in_array($atom, $finalAtoms, true)) {
                $finalAtoms[] = $atom;
            }
        }

        if ($fullJoinedOrder !== '') {
            usort($finalAtoms, static function (string $a, string $b) use ($fullJoinedOrder): int {
                $posA = mb_strpos($fullJoinedOrder, $a);
                $posB = mb_strpos($fullJoinedOrder, $b);

                return ($posA === false ? PHP_INT_MAX : $posA) <=> ($posB === false ? PHP_INT_MAX : $posB);
            });
        }

        return array_values($finalAtoms);
    }

    /**
     * @return array{optimal: string, improvement: string}
     */
    protected function splitDescriptionIntoOptimalAndImprovement(string $desc): array
    {
        $optimal = '';
        $improvement = '';

        if (preg_match('/(?:Mencapai\s+Kompetensi(?:\s+dengan\s+sangat\s+baik)?\s+dalam\s+hal|Menunjukkan\s+penguasaan\s+yang\s+baik\s+dalam)\s+(.+?)(?=(?:\.\s*Perlu\s+(?:peningkatan|bimbingan|pendampingan|penguatan)|$))/is', $desc, $om)) {
            $optimal = trim($om[1], " \t\n\r\0\x0B.");
        }

        if (preg_match('/Perlu\s+(?:peningkatan|bimbingan|pendampingan|penguatan)\s+(?:dalam\s+(?:hal\s+)?)?(.+)$/is', $desc, $im)) {
            $improvement = trim($im[1], " \t\n\r\0\x0B.");
        }

        if ($optimal === '' && $improvement === '' && trim($desc) !== '') {
            $optimal = trim($desc);
        }

        return ['optimal' => $optimal, 'improvement' => $improvement];
    }

    /**
     * @param  array<string, string>  $cookies
     */
    protected function buildCookieHeader(array $cookies): string
    {
        $pairs = [];
        foreach ($cookies as $k => $v) {
            $pairs[] = "{$k}={$v}";
        }

        return implode('; ', $pairs);
    }

    /**
     * Sinkronkan mapping kelompok mapel & status aktif di Rapor Kurnas sesuai /map_mapel e-Rapor.
     *
     * @param  array<int, array{name: string, group_type: string, order_number: int}>  $mappings
     * @param  array<string, mixed>  $summary
     */
    protected function syncSubjectGroupsFromTables(array $mappings, array &$summary): void
    {
        $aliases = [
            'matematika (umum)' => 'matematika',
            'bahasa sunda' => 'bahasa dan sastra sunda',
            'muatan lokal bahasa sunda' => 'bahasa dan sastra sunda',
            'pendidikan jasmani, olahraga, dan kesehatan' => 'pendidikan jasmani olahraga dan kesehatan pjok',
            'prakarya dan kewirausahaan' => 'prakarya dan kewirausahaan pkwu',
            'bahasa arab' => 'bahasa asing pilihan arab',
            'seni budaya' => 'seni dan budaya',
            'seni dan budaya' => 'seni dan budaya',
        ];

        $localSubjectsByNorm = [];
        foreach (Subject::where('is_active', true)->get() as $sub) {
            $localSubjectsByNorm[$this->normName($sub->name)] = $sub;
        }

        foreach ($mappings as $map) {
            $norm = $this->normName($map['name']);
            $subject = $localSubjectsByNorm[$norm] ?? null;
            if (! $subject && isset($aliases[$norm])) {
                $subject = $localSubjectsByNorm[$aliases[$norm]] ?? null;
            }
            if (! $subject) {
                continue;
            }

            KurnasSubjectGroup::updateOrCreate(
                ['subject_id' => $subject->id],
                [
                    'group_type' => $map['group_type'],
                    'order_number' => $map['order_number'],
                    'display_name' => $subject->name,
                    'short_name' => $subject->code ?: strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $subject->name), 0, 8)),
                    'is_transcript' => true,
                    'is_active' => true,
                ]
            );
            $summary['subject_groups_updated']++;
        }

        // Pastikan mapel varian Fase F (Informatika Tingkat Lanjut) tetap aktif bila Informatika aktif di e-Rapor,
        // sedangkan duplikat lokal "Seni Budaya" dinonaktifkan bila mapel resmi "Seni dan Budaya" sudah aktif.
        $infLanjutSub = $localSubjectsByNorm['informatika tingkat lanjut'] ?? null;
        if ($infLanjutSub) {
            KurnasSubjectGroup::where('subject_id', $infLanjutSub->id)->update(['is_active' => true]);
        }

        $canonicalSeni = $localSubjectsByNorm['seni dan budaya'] ?? null;
        $dupSeni = $localSubjectsByNorm['seni budaya'] ?? null;
        if ($canonicalSeni && $dupSeni && $canonicalSeni->id !== $dupSeni->id) {
            $canonActive = KurnasSubjectGroup::where('subject_id', $canonicalSeni->id)->where('is_active', true)->exists();
            if ($canonActive) {
                KurnasSubjectGroup::where('subject_id', $dupSeni->id)->update([
                    'is_active' => false,
                    'is_transcript' => false,
                ]);
            }
        }
    }

    /**
     * Sinkronkan Tujuan Pembelajaran (TP) pada Rapor Kurnas agar sama dengan TP pada e-Rapor,
     * menjaga keterikatan guru & mapel pengampu SISSMA1LE.
     *
     * @param  array<string, mixed>  $tables
     * @param  array<string, mixed>  $summary
     * @param  array<int, int>  $touchedIdsOut
     */
    protected function syncLearningGoalsFromTables(
        array $tables,
        string $semester,
        array &$summary,
        bool $prune = true,
        array &$touchedIdsOut = []
    ): void {
        $remoteTps = $tables['tabel_tp'] ?? [];
        $statusReachable = ! empty($tables['_status_penilaian_ok']);

        if (empty($remoteTps) && ! $statusReachable) {
            return;
        }

        $touchedIds = [];
        $fallbackTeacherId = Teacher::query()->orderBy('id')->value('id');

        foreach ($remoteTps as $tp) {
            $grade = trim((string) ($tp['grade'] ?? 'XII'));
            $fase = trim((string) ($tp['fase'] ?? ($grade === 'X' ? 'E' : 'F')));
            $mapelName = trim((string) ($tp['nm_mapel'] ?? ''));
            $kelasNames = (array) ($tp['kelas_names'] ?? []);
            $code = trim((string) ($tp['code'] ?? 'TP 1'));
            $description = trim((string) ($tp['description'] ?? ''));
            if ($mapelName === '' || $description === '') {
                continue;
            }

            $courseClass = $this->resolveRepresentativeCourseClass($mapelName, $grade, $kelasNames);
            $subject = $courseClass?->subject;
            $teacherId = $courseClass?->teacher_id ?? $fallbackTeacherId;

            if (! $subject) {
                $subject = $this->findSubjectByRemoteName($mapelName, $grade);
            }
            if (! $subject) {
                continue;
            }

            $goal = KurnasLearningGoal::updateOrCreate(
                [
                    'subject_id' => $subject->id,
                    'fase' => $fase,
                    'grade' => $grade,
                    'semester' => $semester,
                    'code' => $code,
                ],
                [
                    'teacher_id' => $teacherId,
                    'description' => $description,
                    'competency_summary' => mb_substr($description, 0, 120),
                    'is_active' => true,
                ]
            );

            $touchedIds[] = $goal->id;
            $summary['learning_goals_synced']++;
        }

        $touchedIdsOut = $touchedIds;

        if ($prune && ($statusReachable || ! empty($remoteTps))) {
            $pruneQuery = KurnasLearningGoal::where('semester', $semester);
            if (! empty($touchedIds)) {
                $pruneQuery->whereNotIn('id', $touchedIds);
            }
            $pruneQuery->delete();
        }
    }

    /**
     * Alias nama mata pelajaran e-Rapor SMA ke nama baku SISSMA1LE.
     *
     * @var array<string, string>
     */
    protected const SUBJECT_ALIASES = [
        'matematika (umum)' => 'matematika',
        'bahasa sunda' => 'bahasa dan sastra sunda',
        'muatan lokal bahasa sunda' => 'bahasa dan sastra sunda',
        'pendidikan jasmani, olahraga, dan kesehatan' => 'pendidikan jasmani olahraga dan kesehatan pjok',
        'prakarya dan kewirausahaan' => 'prakarya dan kewirausahaan pkwu',
        'bahasa arab' => 'bahasa asing pilihan arab',
        'sejarah indonesia' => 'sejarah',
        'seni budaya' => 'seni dan budaya',
    ];

    /**
     * Normalisasikan nama mapel e-Rapor menjadi kunci mapel SISSMA1LE yang tepat
     * termasuk aturan Kurikulum Merdeka: Informatika pada kelas XI & XII
     * di e-Rapor dipetakan menjadi Informatika Tingkat Lanjut di Rapor Kurnas.
     */
    protected function resolveEffectiveRemoteSubjectNorm(string $rawName, ?string $grade = null): string
    {
        $norm = $this->normName($rawName);
        $lowerRaw = strtolower(trim($rawName));
        $aliased = self::SUBJECT_ALIASES[$lowerRaw] ?? self::SUBJECT_ALIASES[$norm] ?? null;
        $effectiveNorm = $aliased !== null ? $this->normName($aliased) : $norm;

        $upperGrade = strtoupper(trim((string) $grade));
        if ($effectiveNorm === 'informatika' && in_array($upperGrade, ['XI', 'XII'], true)) {
            return 'informatika tingkat lanjut';
        }

        return $effectiveNorm;
    }

    /**
     * Pencocokan parsial mapel yang aman agar mapel "Tingkat Lanjut" tidak
     * tertukar dengan mapel reguler (misal Informatika vs Informatika Tingkat Lanjut).
     */
    protected function subjectNormsCompatibleRoughMatch(string $candidateNorm, string $targetNorm): bool
    {
        if ($candidateNorm === '' || $targetNorm === '') {
            return false;
        }

        if ($candidateNorm === $targetNorm) {
            return true;
        }

        $candidateAdvanced = str_contains($candidateNorm, 'tingkat lanjut');
        $targetAdvanced = str_contains($targetNorm, 'tingkat lanjut');
        if ($candidateAdvanced !== $targetAdvanced) {
            return false;
        }

        return str_contains($candidateNorm, $targetNorm) || str_contains($targetNorm, $candidateNorm);
    }

    /**
     * Cek apakah keahlian guru (teaching_subject) sesuai dengan mapel yang diajarkan.
     */
    protected function teacherMatchesSubject(?Teacher $teacher, ?Subject $subject): bool
    {
        if (! $teacher || ! $subject) {
            return false;
        }

        $teachingNorm = $this->normName((string) ($teacher->teaching_subject ?? ''));
        if ($teachingNorm === '') {
            return false;
        }

        $subjNorm = $this->normName($subject->name);
        if ($subjNorm === '') {
            return false;
        }

        if ($teachingNorm === $subjNorm || str_contains($subjNorm, $teachingNorm) || str_contains($teachingNorm, $subjNorm)) {
            return true;
        }

        if ($subjNorm === 'informatika tingkat lanjut' && $teachingNorm === 'informatika') {
            return true;
        }

        return false;
    }

    /**
     * @param  array<int, string>  $kelasNames
     */
    protected function resolveRepresentativeCourseClass(string $remoteMapelName, string $grade, array $kelasNames): ?CourseClass
    {
        $effectiveNorm = $this->resolveEffectiveRemoteSubjectNorm($remoteMapelName, $grade);
        $classIds = SchoolClass::where('grade', $grade)
            ->when(! empty($kelasNames), function ($q) use ($kelasNames): void {
                $q->whereIn('name', $kelasNames);
            })
            ->pluck('id');

        if ($classIds->isEmpty()) {
            $classIds = SchoolClass::where('grade', $grade)->pluck('id');
        }

        $fallbackTeacherId = Teacher::query()->orderBy('id')->value('id');
        $courses = CourseClass::with(['subject', 'teacher'])
            ->whereIn('class_id', $classIds)
            ->orderByDesc('academic_year_id')
            ->get()
            ->sortBy(function (CourseClass $cc) use ($fallbackTeacherId): int {
                if ($this->teacherMatchesSubject($cc->teacher, $cc->subject)) {
                    return 0;
                }
                if ($fallbackTeacherId && $cc->teacher_id === $fallbackTeacherId) {
                    return 3;
                }
                $teaching = trim((string) ($cc->teacher?->teaching_subject ?? ''));

                return $teaching === '' ? 1 : 2;
            })
            ->values();

        foreach ([false, true] as $allowFallbackTeacher) {
            foreach ($courses as $cc) {
                if (! $allowFallbackTeacher && $fallbackTeacherId && $cc->teacher_id === $fallbackTeacherId) {
                    continue;
                }
                $subNorm = $cc->subject ? $this->normName($cc->subject->name) : '';
                if ($subNorm !== '' && $subNorm === $effectiveNorm) {
                    return $cc;
                }
            }

            foreach ($courses as $cc) {
                if (! $allowFallbackTeacher && $fallbackTeacherId && $cc->teacher_id === $fallbackTeacherId) {
                    continue;
                }
                $subNorm = $cc->subject ? $this->normName($cc->subject->name) : '';
                if ($this->subjectNormsCompatibleRoughMatch($subNorm, $effectiveNorm)) {
                    return $cc;
                }
            }
        }

        return null;
    }

    protected function findSubjectByRemoteName(string $rawName, ?string $grade = null): ?Subject
    {
        $effectiveNorm = $this->resolveEffectiveRemoteSubjectNorm($rawName, $grade);
        $subjects = Subject::all();

        foreach ($subjects as $sub) {
            if ($this->normName($sub->name) === $effectiveNorm) {
                return $sub;
            }
        }

        foreach ($subjects as $sub) {
            $subNorm = $this->normName($sub->name);
            if ($this->subjectNormsCompatibleRoughMatch($subNorm, $effectiveNorm)) {
                return $sub;
            }
        }

        return null;
    }

    /**
     * Terapkan pembaruan metadata pengaturan Rapor Kurnas dari e-Rapor (Tanggal/Tempat Rapor, Kepsek, Tema Kokurikuler).
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $summary
     */
    protected function applyRemoteSettingsMetadata(KurnasSetting $setting, array $meta, array &$summary): void
    {
        $updates = [];

        if (! empty($meta['headmaster_name'])) {
            $updates['headmaster_name'] = trim((string) $meta['headmaster_name']);
        }
        if (! empty($meta['headmaster_nip'])) {
            $updates['headmaster_nip'] = trim((string) $meta['headmaster_nip']);
        }
        if (! empty($meta['report_date'])) {
            $updates['report_date'] = trim((string) $meta['report_date']);
        }
        if (! empty($meta['report_place'])) {
            $updates['report_place'] = trim((string) $meta['report_place']);
        }
        if (! empty($meta['cocurricular_themes']) && is_array($meta['cocurricular_themes'])) {
            $updates['cocurricular_themes'] = array_values(array_unique(array_filter(array_map('trim', $meta['cocurricular_themes']))));
            $updates['cocurricular_mode'] = 'kokurikuler_2025';
        }

        if (! empty($updates)) {
            $setting->update($updates);
            $summary['settings_updated'] = true;
        }
    }

    /**
     * Selaraskan nama siswa pada tabel master SISSMA1LE agar sama persis dengan nama resmi di e-Rapor,
     * tanpa menambah/menghapus siswa dan tanpa mengubah kelas, NIS, NISN, maupun guru/mapel yang diampu.
     *
     * @param  array<int, array<string, mixed>>  $remoteStudents
     * @param  array<string, int>  $studentMap
     * @param  Collection<int, Student>  $localStudentsById
     * @param  array<string, mixed>  $summary
     */
    protected function alignMatchedStudentNames(
        array $remoteStudents,
        array $studentMap,
        Collection $localStudentsById,
        array &$summary
    ): void {
        $processedStudentIds = [];

        foreach ($remoteStudents as $row) {
            $pdId = trim((string) ($row['peserta_didik_id'] ?? ''));
            if ($pdId === '' || ! isset($studentMap[$pdId])) {
                continue;
            }

            $localId = $studentMap[$pdId];
            if (isset($processedStudentIds[$localId])) {
                continue;
            }
            $processedStudentIds[$localId] = true;

            /** @var Student|null $student */
            $student = $localStudentsById->get($localId);
            $remoteName = trim((string) preg_replace('/\s+/', ' ', (string) ($row['nm_siswa'] ?? $row['nama'] ?? '')));
            if (! $student || $remoteName === '') {
                continue;
            }

            $localName = trim((string) preg_replace('/\s+/', ' ', (string) $student->name));
            if ($localName !== $remoteName) {
                $student->update(['name' => $remoteName]);
                if ($student->user_id) {
                    User::where('id', $student->user_id)->update(['name' => $remoteName]);
                }
                $summary['student_names_updated']++;
            }
        }
    }

    /**
     * Ambil daftar nama lengkap mata pelajaran dan kode ringkasnya dari /data_mapel e-Rapor v2025.1.
     *
     * @param  array<string, string>  $cookies
     * @return array<int, array{name: string, code: string}>
     */
    protected function fetchV2025MapelCatalog(string $baseUrl, array &$cookies): array
    {
        $resp = $this->requestWithCookies('GET', "{$baseUrl}/data_mapel", $cookies);
        $this->mergeCookies($cookies, $resp);

        if (! $resp->successful()) {
            return [];
        }

        $catalog = [];
        if (preg_match('/<tbody[^>]*>(.*?)<\/tbody>/is', $resp->body(), $tbMatch)
            && preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $tbMatch[1], $rowMatches)) {
            foreach ($rowMatches[1] as $tr) {
                if (! preg_match_all('/<t[dh][^>]*>(.*?)<\/t[dh]>/is', $tr, $cellMatches) || count($cellMatches[1]) < 3) {
                    continue;
                }
                $name = trim(html_entity_decode(preg_replace('/\s+/', ' ', strip_tags($cellMatches[1][1])), ENT_QUOTES, 'UTF-8'));
                $code = strtoupper(trim(html_entity_decode(preg_replace('/\s+/', ' ', strip_tags($cellMatches[1][2])), ENT_QUOTES, 'UTF-8')));
                if ($name !== '' && $code !== '') {
                    $catalog[] = ['name' => $name, 'code' => $code];
                }
            }
        }

        return $catalog;
    }

    /**
     * @param  array<int, array{name: string, code: string}>  $mapelCatalog
     * @param  array<string, array<int, array<string, mixed>>>  $tables
     * @param  array<string, string>  $registeredMapels
     * @param  array<string, string>  $seenStudents
     */
    protected function parse2025LegerXlsxIntoTables(
        string $xlsxBinary,
        array $mapelCatalog,
        array &$tables,
        array &$registeredMapels,
        array &$seenStudents
    ): void {
        $entries = PurePhpZip::readEntriesFromBinary($xlsxBinary);
        $sheetXmlRaw = $entries['xl/worksheets/sheet1.xml'] ?? null;
        if ($sheetXmlRaw === null) {
            return;
        }

        $sharedStrings = [];
        if (isset($entries['xl/sharedStrings.xml'])) {
            $ssXml = @simplexml_load_string($entries['xl/sharedStrings.xml']);
            if ($ssXml !== false) {
                foreach ($ssXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $combined = '';
                        foreach ($si->r as $run) {
                            $combined .= (string) $run->t;
                        }
                        $sharedStrings[] = $combined;
                    }
                }
            }
        }

        $sheetXml = @simplexml_load_string($sheetXmlRaw);
        if ($sheetXml === false || ! isset($sheetXml->sheetData->row)) {
            return;
        }

        $rowsByNum = [];
        foreach ($sheetXml->sheetData->row as $rowNode) {
            $rowNumber = (int) ($rowNode['r'] ?? 0);
            if ($rowNumber <= 0) {
                continue;
            }
            $cells = [];
            foreach ($rowNode->c as $cellNode) {
                $ref = (string) ($cellNode['r'] ?? '');
                $colIdx = $this->xlsxColumnIndex($ref);
                if ($colIdx <= 0) {
                    continue;
                }
                $val = (string) ($cellNode->v ?? '');
                if ((string) ($cellNode['t'] ?? '') === 's' && isset($sharedStrings[(int) $val])) {
                    $val = $sharedStrings[(int) $val];
                }
                $cells[$colIdx] = trim($val);
            }
            $rowsByNum[$rowNumber] = $cells;
        }

        $absentStartCol = null;
        foreach ($rowsByNum[4] ?? [] as $colIdx => $headerVal) {
            if (stripos($headerVal, 'ketidakhadiran') !== false) {
                $absentStartCol = (int) $colIdx;
                break;
            }
        }

        $subjectCodesRow = $rowsByNum[5] ?? [];
        $colSubjectIdMap = $this->mapLegerColumnsToSubjects($subjectCodesRow, $mapelCatalog, $absentStartCol, $tables, $registeredMapels);

        foreach ($rowsByNum as $rowNum => $cells) {
            if ($rowNum < 8) {
                continue;
            }
            $name = trim((string) ($cells[2] ?? ''));
            if ($name === '') {
                continue;
            }
            $rawNisn = trim((string) ($cells[3] ?? ''));
            $rawNis = trim((string) ($cells[4] ?? ''));
            $nisn = $rawNisn === '-' ? '' : $rawNisn;
            $nis = $rawNis === '-' ? '' : $rawNis;

            $pdId = $this->registerBatchStudentIntoTables($name, $nis, $nisn, $tables, $seenStudents);

            foreach ($colSubjectIdMap as $colIdx => $mapelId) {
                $rawScore = str_replace(',', '.', trim((string) ($cells[$colIdx] ?? '')));
                if ($rawScore !== '' && is_numeric($rawScore) && (float) $rawScore > 0) {
                    $tables['tabel_nilaiakhir'][] = [
                        'peserta_didik_id' => $pdId,
                        'mata_pelajaran_id' => $mapelId,
                        'nilai_peng' => (float) $rawScore,
                    ];
                }
            }

            if ($absentStartCol !== null) {
                $sakitRaw = trim((string) ($cells[$absentStartCol] ?? ''));
                $izinRaw = trim((string) ($cells[$absentStartCol + 1] ?? ''));
                $alpaRaw = trim((string) ($cells[$absentStartCol + 2] ?? ''));
                if (is_numeric($sakitRaw) || is_numeric($izinRaw) || is_numeric($alpaRaw)) {
                    $tables['tabel_kehadiran'][] = [
                        'peserta_didik_id' => $pdId,
                        'sakit' => is_numeric($sakitRaw) ? (int) $sakitRaw : 0,
                        'izin' => is_numeric($izinRaw) ? (int) $izinRaw : 0,
                        'alpa' => is_numeric($alpaRaw) ? (int) $alpaRaw : 0,
                    ];
                }
            }
        }
    }

    /**
     * @param  array<int, string>  $subjectCodesRow
     * @param  array<int, array{name: string, code: string}>  $mapelCatalog
     * @param  array<string, array<int, array<string, mixed>>>  $tables
     * @param  array<string, string>  $registeredMapels
     * @return array<int, string>
     */
    protected function mapLegerColumnsToSubjects(
        array $subjectCodesRow,
        array $mapelCatalog,
        ?int $absentStartCol,
        array &$tables,
        array &$registeredMapels
    ): array {
        $catalogQueues = [];
        foreach ($mapelCatalog as $entry) {
            $catalogQueues[$entry['code']][] = $entry['name'];
        }

        $fallbackByCode = [
            'PAIDBP' => 'Pendidikan Agama Islam dan Budi Pekerti',
            'PP' => 'Pendidikan Pancasila',
            'BI' => 'Bahasa Indonesia',
            'MU' => 'Matematika (Umum)',
            'MTL' => 'Matematika Tingkat Lanjut',
            'B' => 'Biologi',
            'F' => 'Fisika',
            'K' => 'Kimia',
            'G' => 'Geografi',
            'S' => 'Sejarah',
            'E' => 'Ekonomi',
            'PJODK' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan',
            'SDB' => 'Seni dan Budaya',
            'PDK' => 'Prakarya dan Kewirausahaan',
            'I' => 'Informatika',
            'MLBS' => 'Bahasa Sunda',
            'BA' => 'Bahasa Arab',
        ];

        $colMap = [];
        $usedByCode = [];
        ksort($subjectCodesRow);

        foreach ($subjectCodesRow as $colIdx => $rawCode) {
            if ($colIdx < 5 || ($absentStartCol !== null && $colIdx >= $absentStartCol)) {
                continue;
            }
            $code = strtoupper(trim($rawCode));
            if ($code === '') {
                continue;
            }

            $occIdx = $usedByCode[$code] ?? 0;
            $usedByCode[$code] = $occIdx + 1;

            $resolvedName = $catalogQueues[$code][$occIdx] ?? ($fallbackByCode[$code] ?? $code);
            if ($code === 'BI' && $occIdx === 1 && ! isset($catalogQueues[$code][1])) {
                $resolvedName = 'Bahasa Inggris';
            }
            if ($code === 'S' && $occIdx === 1 && ! isset($catalogQueues[$code][1])) {
                $resolvedName = 'Sosiologi';
            }

            if (! isset($registeredMapels[$resolvedName])) {
                $mapelId = 'leger-mapel-'.(count($registeredMapels) + 1);
                $registeredMapels[$resolvedName] = $mapelId;
                $tables['tabel_mapel'][] = [
                    'mata_pelajaran_id' => $mapelId,
                    'nm_mapel' => $resolvedName,
                    'nm_ringkas' => $code,
                ];
            }

            $colMap[$colIdx] = $registeredMapels[$resolvedName];
        }

        return $colMap;
    }

    protected function xlsxColumnIndex(string $cellRef): int
    {
        $letters = strtoupper((string) preg_replace('/[^A-Za-z]/', '', $cellRef));
        if ($letters === '') {
            return 0;
        }

        $index = 0;
        $length = strlen($letters);
        for ($i = 0; $i < $length; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - 64);
        }

        return $index;
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $target
     */
    protected function mergeDecodedJsonTables(string $jsonRaw, array &$target): void
    {
        $decoded = json_decode($jsonRaw, true);
        if (! is_array($decoded)) {
            return;
        }

        foreach ($decoded as $chunk) {
            if (! is_array($chunk) || empty($chunk['tabel']) || ! isset($chunk['data']) || ! is_array($chunk['data'])) {
                continue;
            }
            $rawName = strtolower(trim((string) $chunk['tabel']));
            $shortName = str_contains($rawName, '.') ? substr($rawName, strrpos($rawName, '.') + 1) : $rawName;
            $target[$shortName] = $chunk['data'];
            $target[$rawName] = $chunk['data'];
        }
    }

    /**
     * Cocokkan seluruh siswa Master Data dengan peserta_didik_id pada tabel_siswa e-Rapor (NISN -> NIS -> Nama).
     *
     * @param  array<int, array<string, mixed>>  $remoteStudents
     * @param  array{by_nisn: array<string, int>, by_nis: array<string, int>, by_name: array<string, int>}  $lookup
     * @return array{matched: array<string, int>, unmatched_count: int}
     */
    protected function mapRemoteStudentsToLocal(array $remoteStudents, array $lookup): array
    {
        $matched = [];
        $unmatched = 0;

        foreach ($remoteStudents as $row) {
            $pdId = trim((string) ($row['peserta_didik_id'] ?? ''));
            if ($pdId === '') {
                continue;
            }

            $nisn = $this->normId((string) ($row['nisn'] ?? ''));
            $nis = $this->normId((string) ($row['nis'] ?? $row['nipd'] ?? ''));
            $name = $this->normName((string) ($row['nm_siswa'] ?? $row['nama'] ?? ''));

            $localId = null;
            if ($nisn !== '' && isset($lookup['by_nisn'][$nisn])) {
                $localId = $lookup['by_nisn'][$nisn];
            } elseif ($nisn !== '' && isset($lookup['by_nisn'][ltrim($nisn, '0')])) {
                $localId = $lookup['by_nisn'][ltrim($nisn, '0')];
            } elseif ($nis !== '' && isset($lookup['by_nis'][$nis])) {
                $localId = $lookup['by_nis'][$nis];
            } elseif ($name !== '' && isset($lookup['by_name'][$name])) {
                $localId = $lookup['by_name'][$name];
            }

            if ($localId !== null) {
                $matched[$pdId] = $localId;
            } else {
                $unmatched++;
            }
        }

        return ['matched' => $matched, 'unmatched_count' => $unmatched];
    }

    /**
     * Impor seluruh nilai akhir & deskripsi capaian mata pelajaran tanpa mengubah master guru/mapel/kelas.
     *
     * @param  array<string, array<int, array<string, mixed>>>  $tables
     * @param  array<string, int>  $studentMap
     * @param  Collection<int, Student>  $localStudentsById
     * @param  array<string, mixed>  $summary
     */
    protected function importSubjectScoresAndDescriptions(
        array $tables,
        array $studentMap,
        Collection $localStudentsById,
        int $academicYearId,
        string $semester,
        array &$summary
    ): void {
        $mapelNamesById = [];
        foreach ($tables['tabel_mapel'] ?? [] as $m) {
            $id = trim((string) ($m['mata_pelajaran_id'] ?? $m['id_mapel'] ?? ''));
            $name = trim((string) ($m['nm_mapel'] ?? $m['nm_ringkas'] ?? ''));
            if ($id !== '' && $name !== '') {
                $mapelNamesById[$id] = $name;
            }
        }

        $localSubjects = Subject::all();
        $localSubjectsByNorm = [];
        foreach ($localSubjects as $sub) {
            $localSubjectsByNorm[$this->normName($sub->name)] = $sub;
        }

        $classIdsNeeded = $localStudentsById->pluck('class_id')->filter()->unique()->values()->all();
        $classGradesById = SchoolClass::whereIn('id', $classIdsNeeded)->pluck('grade', 'id')->all();
        $existingClassCourses = CourseClass::with(['subject', 'teacher'])
            ->whereIn('class_id', $classIdsNeeded)
            ->orderByRaw('CASE WHEN academic_year_id = ? THEN 0 ELSE 1 END', [$academicYearId])
            ->orderByDesc('academic_year_id')
            ->get()
            ->groupBy('class_id');

        $resolveLocalSubject = function (string $remoteMapelId, ?string $inlineName = null, ?string $grade = null) use (
            $mapelNamesById,
            $localSubjectsByNorm,
            &$summary
        ): ?Subject {
            $rawName = trim((string) ($inlineName ?: ($mapelNamesById[$remoteMapelId] ?? '')));
            if ($rawName === '') {
                return null;
            }
            $effectiveNorm = $this->resolveEffectiveRemoteSubjectNorm($rawName, $grade);
            if (isset($localSubjectsByNorm[$effectiveNorm])) {
                return $localSubjectsByNorm[$effectiveNorm];
            }
            foreach ($localSubjectsByNorm as $subNorm => $subModel) {
                if ($this->subjectNormsCompatibleRoughMatch($subNorm, $effectiveNorm)) {
                    return $subModel;
                }
            }
            $summary['unmatched_subjects'][$rawName] = true;

            return null;
        };

        $fallbackTeacherId = Teacher::query()->orderBy('id')->value('id');

        $resolveExistingClassCourse = function (int $classId, string $remoteMapelId, ?string $inlineName = null, ?string $grade = null) use (
            $mapelNamesById,
            $existingClassCourses,
            $fallbackTeacherId
        ): ?CourseClass {
            $rawName = trim((string) ($inlineName ?: ($mapelNamesById[$remoteMapelId] ?? '')));
            if ($rawName === '') {
                return null;
            }
            $classCourses = $existingClassCourses->get($classId);
            if (! $classCourses || $classCourses->isEmpty()) {
                return null;
            }

            $ordered = $classCourses
                ->sortBy(function (CourseClass $cc) use ($fallbackTeacherId): int {
                    if ($this->teacherMatchesSubject($cc->teacher, $cc->subject)) {
                        return 0;
                    }
                    if ($fallbackTeacherId && $cc->teacher_id === $fallbackTeacherId) {
                        return 3;
                    }
                    $teaching = trim((string) ($cc->teacher?->teaching_subject ?? ''));

                    return $teaching === '' ? 1 : 2;
                })
                ->values();

            $effectiveNorm = $this->resolveEffectiveRemoteSubjectNorm($rawName, $grade);

            foreach ([false, true] as $allowFallbackTeacher) {
                foreach ($ordered as $cc) {
                    if (! $allowFallbackTeacher && $fallbackTeacherId && $cc->teacher_id === $fallbackTeacherId) {
                        continue;
                    }
                    $ccSubjNorm = $cc->subject ? $this->normName($cc->subject->name) : '';
                    if ($ccSubjNorm !== '' && $ccSubjNorm === $effectiveNorm) {
                        return $cc;
                    }
                }

                foreach ($ordered as $cc) {
                    if (! $allowFallbackTeacher && $fallbackTeacherId && $cc->teacher_id === $fallbackTeacherId) {
                        continue;
                    }
                    $ccSubjNorm = $cc->subject ? $this->normName($cc->subject->name) : '';
                    if ($this->subjectNormsCompatibleRoughMatch($ccSubjNorm, $effectiveNorm)) {
                        return $cc;
                    }
                }
            }

            return null;
        };

        $descByKey = [];
        foreach ($tables['tabel_deskripsi'] ?? [] as $d) {
            $pdId = trim((string) ($d['peserta_didik_id'] ?? ''));
            $mapelId = trim((string) ($d['mata_pelajaran_id'] ?? ''));
            $inlineMapel = trim((string) ($d['nm_mapel'] ?? ''));
            if ($pdId === '' || ($mapelId === '' && $inlineMapel === '')) {
                continue;
            }
            $parts = [];
            foreach (['deskripsi_peng_m', 'deskripsi_ket_m', 'deskripsi', 'deskripsi_peng_o', 'deskripsi_ket_o'] as $col) {
                $val = trim((string) ($d[$col] ?? ''));
                if ($val !== '' && ! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-/i', $val)) {
                    $parts[] = rtrim($val, ". \t\n\r");
                    if (in_array($col, ['deskripsi_peng_m', 'deskripsi_ket_m', 'deskripsi'], true) && count($parts) >= 2) {
                        break;
                    }
                }
            }
            $joined = trim(implode('. ', array_unique(array_filter($parts))));
            if ($joined !== '') {
                $cleanJoined = rtrim($joined, '.').'.';
                if ($mapelId !== '') {
                    $descByKey["{$pdId}|{$mapelId}"] = $cleanJoined;
                }
                if ($inlineMapel !== '') {
                    $descByKey["{$pdId}|name:".$this->normName($inlineMapel)] = $cleanJoined;
                }
                if ($mapelId !== '' && isset($mapelNamesById[$mapelId])) {
                    $descByKey["{$pdId}|name:".$this->normName($mapelNamesById[$mapelId])] = $cleanJoined;
                }
            }
        }

        $courseClassCache = [];
        $goalsBySubjectGrade = KurnasLearningGoal::where('semester', $semester)
            ->get()
            ->groupBy(fn (KurnasLearningGoal $g): string => $g->subject_id.'|'.$g->grade);

        $upsertRows = [];
        $nowStr = now()->toDateTimeString();

        foreach ($tables['tabel_nilaiakhir'] ?? [] as $row) {
            $pdId = trim((string) ($row['peserta_didik_id'] ?? ''));
            $mapelId = trim((string) ($row['mata_pelajaran_id'] ?? ''));
            if (! isset($studentMap[$pdId]) || $mapelId === '') {
                continue;
            }

            /** @var Student|null $student */
            $student = $localStudentsById->get($studentMap[$pdId]);
            if (! $student || ! $student->class_id) {
                continue;
            }

            $rawScore = $row['nilai_peng'] ?? $row['nilai_ket'] ?? $row['nilai_akhir'] ?? $row['nilai'] ?? null;
            if (! is_numeric($rawScore)) {
                continue;
            }
            $scoreVal = round((float) $rawScore, 2);

            $inlineName = $row['nm_mapel'] ?? null;
            $rawName = trim((string) ($inlineName ?: ($mapelNamesById[$mapelId] ?? '')));
            $grade = (string) ($classGradesById[(int) $student->class_id] ?? '');
            $ccCacheKey = $student->class_id.'|'.$grade.'|'.$this->normName($rawName).'|'.$academicYearId;

            if (! array_key_exists($ccCacheKey, $courseClassCache)) {
                $cc = $resolveExistingClassCourse((int) $student->class_id, $mapelId, $inlineName, $grade);

                if (! $cc) {
                    $subject = $resolveLocalSubject($mapelId, $inlineName, $grade);
                    if ($subject) {
                        $sameClassInformatikaTeacherId = null;
                        if ($this->normName($subject->name) === 'informatika tingkat lanjut') {
                            $sameClassCandidate = CourseClass::with(['subject', 'teacher'])
                                ->where('class_id', $student->class_id)
                                ->whereHas('subject', fn ($q) => $q->whereRaw('LOWER(name) = ?', ['informatika']))
                                ->orderByDesc('academic_year_id')
                                ->first();

                            if ($sameClassCandidate && $this->teacherMatchesSubject($sameClassCandidate->teacher, $subject)) {
                                $sameClassInformatikaTeacherId = $sameClassCandidate->teacher_id;
                            }
                        }

                        $sameClassAliasTeacherId = null;
                        if ($this->normName($subject->name) === 'seni dan budaya') {
                            $sameClassAliasTeacherId = CourseClass::where('class_id', $student->class_id)
                                ->whereHas('subject', fn ($q) => $q->whereRaw('LOWER(name) = ?', ['seni budaya']))
                                ->orderByDesc('academic_year_id')
                                ->value('teacher_id');
                        }

                        $sameGradeTeacherId = CourseClass::where('subject_id', $subject->id)
                            ->whereHas('schoolClass', fn ($q) => $q->where('grade', $grade))
                            ->orderByDesc('academic_year_id')
                            ->value('teacher_id');

                        $sissmaTeacherId = CourseClass::where('class_id', $student->class_id)
                            ->where('subject_id', $subject->id)
                            ->orderByDesc('academic_year_id')
                            ->value('teacher_id')
                            ?? $sameClassInformatikaTeacherId
                            ?? $sameClassAliasTeacherId
                            ?? $sameGradeTeacherId
                            ?? CourseClass::where('subject_id', $subject->id)
                                ->orderByDesc('academic_year_id')
                                ->value('teacher_id')
                            ?? $fallbackTeacherId;

                        if ($sissmaTeacherId) {
                            $cc = CourseClass::firstOrCreate(
                                [
                                    'subject_id' => $subject->id,
                                    'class_id' => $student->class_id,
                                    'academic_year_id' => $academicYearId,
                                ],
                                [
                                    'teacher_id' => $sissmaTeacherId,
                                    'kktp' => 75,
                                    'is_active' => true,
                                ]
                            );
                        }
                    }
                }

                $courseClassCache[$ccCacheKey] = $cc;
            }

            /** @var CourseClass|null $courseClass */
            $courseClass = $courseClassCache[$ccCacheKey];
            if (! $courseClass) {
                continue;
            }

            $desc = $descByKey["{$pdId}|{$mapelId}"]
                ?? ($rawName !== '' ? ($descByKey["{$pdId}|name:".$this->normName($rawName)] ?? '') : '');
            $parsedDesc = $desc !== '' ? $this->splitDescriptionIntoOptimalAndImprovement($desc) : ['optimal' => '', 'improvement' => ''];

            $optimalTpIds = [];
            $improvementTpIds = [];
            $courseSubjectId = $courseClass->subject_id;
            $studentGrade = $courseClass->schoolClass?->grade ?? ($student->schoolClass?->grade ?? ($grade !== '' ? $grade : 'X'));
            if ($desc !== '' && $courseSubjectId) {
                foreach ($goalsBySubjectGrade->get($courseSubjectId.'|'.$studentGrade, collect()) as $tpGoal) {
                    if ($parsedDesc['optimal'] !== '' && str_contains($parsedDesc['optimal'], $tpGoal->description)) {
                        $optimalTpIds[] = $tpGoal->id;
                    }
                    if ($parsedDesc['improvement'] !== '' && str_contains($parsedDesc['improvement'], $tpGoal->description)) {
                        $improvementTpIds[] = $tpGoal->id;
                    }
                }
            }

            $rowKey = $courseClass->id.'|'.$student->id.'|'.$semester;
            $upsertRows[$rowKey] = [
                'course_class_id' => $courseClass->id,
                'student_id' => $student->id,
                'academic_year_id' => $academicYearId,
                'semester' => $semester,
                'score' => $scoreVal,
                'optimal_tp_ids' => ! empty($optimalTpIds) ? json_encode($optimalTpIds) : null,
                'improvement_tp_ids' => ! empty($improvementTpIds) ? json_encode($improvementTpIds) : null,
                'optimal_description' => $parsedDesc['optimal'] !== '' ? $parsedDesc['optimal'] : null,
                'improvement_description' => $parsedDesc['improvement'] !== '' ? $parsedDesc['improvement'] : null,
                'full_description' => $desc !== '' ? $desc : null,
                'created_at' => $nowStr,
                'updated_at' => $nowStr,
            ];
        }

        if (! empty($upsertRows)) {
            $dedupedRows = array_values($upsertRows);
            foreach (array_chunk($dedupedRows, 500) as $chunk) {
                KurnasCourseScore::upsert(
                    $chunk,
                    ['course_class_id', 'student_id', 'semester'],
                    [
                        'academic_year_id',
                        'score',
                        'optimal_tp_ids',
                        'improvement_tp_ids',
                        'optimal_description',
                        'improvement_description',
                        'full_description',
                        'updated_at',
                    ]
                );
            }

            $summary['scores_synced'] += count($dedupedRows);
            foreach ($dedupedRows as $r) {
                if (! empty($r['full_description'])) {
                    $summary['descriptions_synced']++;
                }
            }

            // Jika sinkronisasi bersifat otoritatif penuh untuk kelas/siswa (e-Rapor v2025.1),
            // pangkas nilai usang mapel yang tidak ada di e-Rapor (mis. mapel pilihan kelas lain / duplikat).
            if (! empty($tables['_authoritative_score_sync'])) {
                $syncedCourseIdsByStudent = [];
                foreach ($dedupedRows as $r) {
                    $syncedCourseIdsByStudent[(int) $r['student_id']][] = (int) $r['course_class_id'];
                }
                foreach ($syncedCourseIdsByStudent as $stId => $keepCourseIds) {
                    $keepCourseIds = array_values(array_unique($keepCourseIds));
                    if (! empty($keepCourseIds)) {
                        KurnasCourseScore::where('student_id', $stId)
                            ->where('academic_year_id', $academicYearId)
                            ->where('semester', $semester)
                            ->whereNotIn('course_class_id', $keepCourseIds)
                            ->delete();
                    }
                }
            }
        }

        $summary['unmatched_subjects'] = $this->normalizeSummaryLabelList($summary['unmatched_subjects'] ?? []);
    }

    /**
     * Impor data Kokurikuler 2025 atau P5 klasik beserta catatan/deskripsi per siswa.
     *
     * @param  array<string, array<int, array<string, mixed>>>  $tables
     * @param  array<string, int>  $studentMap
     * @param  Collection<int, Student>  $localStudentsById
     * @param  array<string, mixed>  $summary
     */
    protected function importCocurricularData(
        array $tables,
        array $studentMap,
        Collection $localStudentsById,
        KurnasSetting $setting,
        int $academicYearId,
        string $semester,
        array &$summary
    ): void {
        $is2025 = $setting->usesKokurikuler2025();

        // 1. Cek format v2025.1 (kegiatan_kokurikuler & tabel_nildplkokurikuler) lebih dahulu
        $activities2025 = $tables['kegiatan_kokurikuler'] ?? [];
        $scores2025 = $tables['tabel_nildplkokurikuler'] ?? [];
        $desc2025 = $tables['tabel_deskripsikurikuler'] ?? [];

        if (! empty($activities2025) || ! empty($scores2025)) {
            $projectMap = [];
            $syncedFases = [];
            foreach ($activities2025 as $act) {
                $idAct = (string) ($act['id_kokurikuler'] ?? $act['id'] ?? '');
                $title = trim((string) ($act['nama_kegiatan'] ?? $act['judul'] ?? 'Kegiatan Kokurikuler'));
                $theme = trim((string) ($act['tema'] ?? $title));
                $fase = trim((string) ($act['fase'] ?? ''));
                $grade = trim((string) ($act['grade'] ?? 'Semua'));
                $dims = ! empty($act['target_dimensions']) && is_array($act['target_dimensions'])
                    ? $act['target_dimensions']
                    : array_keys(KurnasCocurricularProject::GRADUATE_DIMENSIONS_2025);

                $matchCriteria = [
                    'academic_year_id' => $academicYearId,
                    'semester' => $semester,
                    'title' => $title,
                ];
                if ($fase !== '') {
                    $matchCriteria['fase'] = $fase;
                    $matchCriteria['grade'] = $grade;
                    $syncedFases[$fase] = true;
                }

                $project = KurnasCocurricularProject::updateOrCreate(
                    $matchCriteria,
                    [
                        'grade' => $grade,
                        'fase' => $fase !== '' ? $fase : 'E/F',
                        'theme' => $theme,
                        'description' => trim((string) ($act['deskripsi'] ?? '')),
                        'target_dimensions' => $dims,
                    ]
                );
                if ($idAct !== '') {
                    $projectMap[$idAct] = $project;
                }
                $summary['cocurricular_projects_synced']++;
            }

            if (! empty($syncedFases)) {
                KurnasCocurricularProject::where('academic_year_id', $academicYearId)
                    ->where('semester', $semester)
                    ->where('grade', 'XI / XII')
                    ->delete();
            }

            $grouped = [];
            foreach ($scores2025 as $row) {
                $pdId = trim((string) ($row['peserta_didik_id'] ?? ''));
                if (! isset($studentMap[$pdId])) {
                    continue;
                }
                $actId = (string) ($row['id_kokurikuler'] ?? 'default');
                $dim = trim((string) ($row['dimensi'] ?? $row['nm_dimensi'] ?? 'Penalaran Kritis'));
                $sub = trim((string) ($row['subdimensi'] ?? $row['nm_subdimensi'] ?? ''));
                $pred = KurnasCocurricularProject::normalizePredicate((string) ($row['nilai'] ?? $row['predikat'] ?? '2'), $is2025);

                $grouped[$actId][$studentMap[$pdId]]['dims'][$dim] = $pred;
                if ($sub !== '') {
                    $grouped[$actId][$studentMap[$pdId]]['subs'][$dim][$sub] = $pred;
                }
            }

            $descMap2025 = [];
            foreach ($desc2025 as $d) {
                $pdId = trim((string) ($d['peserta_didik_id'] ?? ''));
                $actId = (string) ($d['id_kokurikuler'] ?? 'default');
                if (isset($studentMap[$pdId]) && ! empty($d['deskripsi'])) {
                    $descMap2025[$actId][$studentMap[$pdId]] = trim((string) $d['deskripsi']);
                }
            }

            foreach ($grouped as $actId => $byStudent) {
                $project = $projectMap[$actId] ?? KurnasCocurricularProject::firstOrCreate(
                    [
                        'academic_year_id' => $academicYearId,
                        'semester' => $semester,
                        'title' => 'Kokurikuler Terintegrasi',
                    ],
                    [
                        'grade' => 'Semua',
                        'fase' => 'E/F',
                        'theme' => 'Penguatan 8 Dimensi Profil Lulusan',
                        'target_dimensions' => array_keys(KurnasCocurricularProject::GRADUATE_DIMENSIONS_2025),
                    ]
                );

                foreach ($byStudent as $studentId => $payload) {
                    $descText = $descMap2025[$actId][$studentId] ?? null;
                    $score = KurnasCocurricularScore::updateOrCreate(
                        ['project_id' => $project->id, 'student_id' => $studentId],
                        [
                            'dimension_scores' => $payload['dims'] ?? [],
                            'subdimension_scores' => $payload['subs'] ?? [],
                            'process_notes' => $descText,
                            'generated_description' => $descText,
                        ]
                    );
                    if (! $descText) {
                        $auto = $score->buildAutoNarrative($project);
                        if ($auto !== '') {
                            $score->update(['generated_description' => $auto, 'process_notes' => $auto]);
                        }
                    }
                    $summary['cocurricular_scores_synced']++;
                }
            }
        }

        // 1b. Capaian & narasi Kokurikuler verbatim per siswa dari PDF Rapor e-Rapor v2025.1
        $pdfKokuRows = $tables['tabel_pdf_kokurikuler'] ?? [];
        $pdfKokuChecked = $tables['_pdf_koku_checked_pd_ids'] ?? [];
        $pdfSyncedProjectIdsByStudent = [];

        if (! empty($pdfKokuRows)) {
            $existingProjects = KurnasCocurricularProject::where('academic_year_id', $academicYearId)
                ->where('semester', $semester)
                ->get();

            foreach ($pdfKokuRows as $entry) {
                $pdId = trim((string) ($entry['peserta_didik_id'] ?? ''));
                if (! isset($studentMap[$pdId])) {
                    continue;
                }
                $studentId = $studentMap[$pdId];
                $student = $localStudentsById->get($studentId);
                $stGrade = $student?->schoolClass?->grade ?: trim((string) ($entry['grade'] ?? ''));
                $stFase = trim((string) ($entry['fase'] ?? '')) ?: ($stGrade === 'X' ? 'E' : 'F');
                $activities = (array) ($entry['activities'] ?? []);
                $dims = (array) ($entry['dims'] ?? []);
                $subs = (array) ($entry['subs'] ?? []);
                $verbatimText = trim((string) ($entry['text'] ?? ''));

                if ($verbatimText === '') {
                    continue;
                }

                $targetProjects = collect();
                foreach ($activities as $actTitle) {
                    $actNorm = $this->normName((string) $actTitle);
                    if ($actNorm === '') {
                        continue;
                    }
                    $foundProj = $existingProjects->first(function (KurnasCocurricularProject $proj) use ($actNorm, $stGrade): bool {
                        $titleMatch = $this->normName($proj->title) === $actNorm;
                        $gradeMatch = $stGrade === '' || $proj->grade === $stGrade || $proj->grade === 'Semua';

                        return $titleMatch && $gradeMatch;
                    }) ?? $existingProjects->first(fn (KurnasCocurricularProject $proj): bool => $this->normName($proj->title) === $actNorm);

                    if (! $foundProj) {
                        $foundProj = KurnasCocurricularProject::create([
                            'academic_year_id' => $academicYearId,
                            'semester' => $semester,
                            'title' => (string) $actTitle,
                            'grade' => $stGrade !== '' ? $stGrade : 'Semua',
                            'fase' => $stFase,
                            'theme' => (string) $actTitle,
                            'target_dimensions' => ! empty($dims) ? array_keys($dims) : array_keys(KurnasCocurricularProject::GRADUATE_DIMENSIONS_2025),
                        ]);
                        $existingProjects->push($foundProj);
                    }
                    $targetProjects->push($foundProj);
                }

                if ($targetProjects->isEmpty()) {
                    $fallbackProj = $existingProjects->first(
                        fn (KurnasCocurricularProject $proj): bool => $stGrade === '' || $proj->grade === $stGrade || $proj->grade === 'Semua'
                    );
                    if ($fallbackProj) {
                        $targetProjects->push($fallbackProj);
                    }
                }

                foreach ($targetProjects as $project) {
                    $scoped = KurnasCocurricularScore::filterDimensionsForProject($dims, $subs, $project);
                    $scopedNarrative = KurnasCocurricularScore::scopeNarrativeForProject(
                        $verbatimText,
                        $project,
                        $scoped['dimension_scores'],
                        $scoped['subdimension_scores']
                    );

                    KurnasCocurricularScore::updateOrCreate(
                        ['project_id' => $project->id, 'student_id' => $studentId],
                        [
                            'dimension_scores' => $scoped['dimension_scores'],
                            'subdimension_scores' => $scoped['subdimension_scores'],
                            'process_notes' => $scopedNarrative,
                            'generated_description' => $scopedNarrative,
                        ]
                    );
                    $pdfSyncedProjectIdsByStudent[$studentId][] = $project->id;
                    $summary['cocurricular_scores_synced']++;
                }
            }
        }

        if (! empty($pdfKokuChecked)) {
            $yearProjectIds = KurnasCocurricularProject::where('academic_year_id', $academicYearId)
                ->where('semester', $semester)
                ->pluck('id');
            if ($yearProjectIds->isNotEmpty()) {
                foreach (array_keys($pdfKokuChecked) as $pdId) {
                    if (! isset($studentMap[$pdId])) {
                        continue;
                    }
                    $studentId = $studentMap[$pdId];
                    $keepIds = $pdfSyncedProjectIdsByStudent[$studentId] ?? [];
                    $delQ = KurnasCocurricularScore::where('student_id', $studentId)
                        ->whereIn('project_id', $yearProjectIds);
                    if (! empty($keepIds)) {
                        $delQ->whereNotIn('project_id', $keepIds);
                    }
                    $delQ->delete();
                }
            }
        }

        if (! empty($activities2025) || ! empty($scores2025) || ! empty($pdfKokuRows) || ! empty($pdfKokuChecked)) {
            return;
        }

        // 2. Dukungan penuh format e-Rapor v23.2 (profil_project, profil_tema, nilai_profil_projek, nilai_catatanprojek)
        $themesById = [];
        foreach ($tables['profil_tema'] ?? [] as $t) {
            $themesById[(string) ($t['id_tema'] ?? '')] = trim((string) ($t['nama_tema'] ?? 'Kokurikuler'));
        }
        $dimById = [];
        foreach ($tables['refprofil_dimensi'] ?? [] as $d) {
            $dimById[(string) ($d['id_dimensi'] ?? '')] = trim((string) ($d['dimensi'] ?? $d['nama_dimensi'] ?? ''));
        }
        $subById = [];
        foreach ($tables['refprofil_subelemen'] ?? [] as $s) {
            $subById[(string) ($s['id_subelemen'] ?? '')] = trim((string) ($s['subelemen'] ?? $s['nama_subelemen'] ?? ''));
        }
        $kelasById = [];
        foreach ($tables['tabel_kelas'] ?? [] as $k) {
            $kelasById[(string) ($k['id_kelas'] ?? '')] = trim((string) ($k['nm_kelas'] ?? ''));
        }

        $localClassesByNorm = [];
        foreach (SchoolClass::all() as $sc) {
            $localClassesByNorm[$this->normName($sc->name)] = $sc;
        }

        $projectByRemoteId = [];
        foreach ($tables['profil_project'] ?? [] as $p) {
            $remoteId = (string) ($p['id_project'] ?? '');
            if ($remoteId === '') {
                continue;
            }
            $title = trim((string) ($p['nama_project'] ?? 'Kegiatan Kokurikuler'));
            $theme = $themesById[(string) ($p['id_tema'] ?? '')] ?? 'Kearifan Lokal';
            $remoteKelasName = $kelasById[(string) ($p['id_kelas'] ?? '')] ?? '';
            $localClass = $localClassesByNorm[$this->normName($remoteKelasName)] ?? null;
            $grade = $localClass?->grade ?? 'X';
            $fase = $grade === 'X' ? 'E' : 'F';

            $project = KurnasCocurricularProject::firstOrCreate(
                [
                    'academic_year_id' => $academicYearId,
                    'semester' => $semester,
                    'title' => $title,
                    'school_class_id' => $localClass?->id,
                ],
                [
                    'grade' => $grade,
                    'fase' => $fase,
                    'theme' => $theme,
                    'description' => trim((string) ($p['deskripsi'] ?? '')),
                    'target_dimensions' => ['Kemandirian', 'Penalaran Kritis', 'Kolaborasi'],
                ]
            );
            $projectByRemoteId[$remoteId] = $project;
            $summary['cocurricular_projects_synced']++;
        }

        $notesByKey = [];
        foreach ($tables['nilai_catatanprojek'] ?? [] as $noteRow) {
            $pdId = trim((string) ($noteRow['peserta_didik_id'] ?? ''));
            $projId = trim((string) ($noteRow['id_project'] ?? ''));
            $cat = trim((string) ($noteRow['catatan'] ?? ''));
            if ($pdId !== '' && $cat !== '') {
                $notesByKey["{$projId}|{$pdId}"] = $cat;
            }
        }

        $studentProjScores = [];
        foreach ($tables['nilai_profil_projek'] ?? [] as $np) {
            $pdId = trim((string) ($np['peserta_didik_id'] ?? ''));
            $projId = trim((string) ($np['id_project'] ?? ''));
            if (! isset($studentMap[$pdId], $projectByRemoteId[$projId])) {
                continue;
            }

            $dimLabel = trim((string) ($dimById[(string) ($np['id_dimensi'] ?? '')] ?? $np['dimensi'] ?? 'Karakter & Profil Lulusan'));
            $subLabel = trim((string) ($subById[(string) ($np['id_subelemen'] ?? '')] ?? ''));
            $rawVal = (string) ($np['nilai'] ?? $np['predikat'] ?? '3');
            $normalized = $this->mapLegacyOr2025Predicate($rawVal, $is2025);

            $studentProjScores[$projId][$pdId]['dims'][$dimLabel] = $normalized;
            if ($subLabel !== '') {
                $studentProjScores[$projId][$pdId]['subs'][$dimLabel][$subLabel] = $normalized;
            }
        }

        foreach ($studentProjScores as $projId => $byPd) {
            $project = $projectByRemoteId[$projId];
            $usedDims = [];
            foreach ($byPd as $pdId => $data) {
                $studentId = $studentMap[$pdId];
                $dims = $data['dims'] ?? [];
                $subs = $data['subs'] ?? [];
                $usedDims = array_values(array_unique(array_merge($usedDims, array_keys($dims))));

                $note = $notesByKey["{$projId}|{$pdId}"] ?? null;
                $score = KurnasCocurricularScore::updateOrCreate(
                    ['project_id' => $project->id, 'student_id' => $studentId],
                    [
                        'dimension_scores' => $dims,
                        'subdimension_scores' => $subs,
                        'process_notes' => $note,
                        'generated_description' => $note,
                    ]
                );

                if (! $note) {
                    $auto = $score->buildAutoNarrative($project);
                    if ($auto !== '') {
                        $score->update(['generated_description' => $auto, 'process_notes' => $auto]);
                    }
                }
                $summary['cocurricular_scores_synced']++;
            }

            if (! empty($usedDims)) {
                $project->update(['target_dimensions' => $usedDims]);
            }
        }
    }

    /**
     * Impor seluruh nilai & deskripsi ekstrakurikuler dari tabel_nilai_ekstra + tabel_kelas_ekskul.
     *
     * @param  array<string, array<int, array<string, mixed>>>  $tables
     * @param  array<string, int>  $studentMap
     * @param  Collection<int, Student>  $localStudentsById
     * @param  array<string, mixed>  $summary
     */
    protected function importExtracurricularScores(
        array $tables,
        array $studentMap,
        Collection $localStudentsById,
        int $academicYearId,
        string $semester,
        array &$summary
    ): void {
        $ekskulClassesById = [];
        foreach ($tables['tabel_kelas_ekskul'] ?? [] as $ke) {
            $id = trim((string) ($ke['id_kelas_ekskul'] ?? $ke['ekskul_rombel_id'] ?? $ke['id_ekskul'] ?? ''));
            $name = trim((string) ($ke['nm_ekskul'] ?? $ke['nama_ekskul'] ?? ''));
            if ($id !== '' && $name !== '') {
                $ekskulClassesById[$id] = $name;
            }
        }

        $refEkstraById = [];
        foreach ($tables['refekstra_kurikuler'] ?? [] as $re) {
            $id = trim((string) ($re['id_ekstra'] ?? $re['ekstra_id'] ?? ''));
            $name = trim((string) ($re['nm_ekstra'] ?? $re['nama_ekstra'] ?? ''));
            if ($id !== '' && $name !== '') {
                $refEkstraById[$id] = $name;
            }
        }

        $localExtrasByNorm = [];
        foreach (Extracurricular::all() as $extra) {
            $localExtrasByNorm[$this->normName($extra->name)] = $extra;
        }

        $aliases = [
            'karya ilmiah remaja kir' => 'karya ilmiah remaja kir',
            'karya ilmiah siswa' => 'karya ilmiah remaja kir',
            'seni tari dks art' => 'dks art dekorasi seni',
            'dks art' => 'dks art dekorasi seni',
            'volleyball' => 'volley ball',
            'volly' => 'volley ball',
            'ikatan remaja mesjid irma' => 'ikatan remaja masjid irma',
            'irma' => 'ikatan remaja masjid irma',
            'pmr' => 'palang merah remaja pmr',
            'seni musik modern band' => 'band',
            'seni musik band' => 'band',
            'karawitan' => 'seni tradisional',
            'english club' => 'english club',
            'paskibra' => 'paskibra',
            'papkhas' => 'papkhas',
            'pramuka' => 'pramuka',
            'futsal' => 'futsal',
            'karate' => 'karate',
            'silat' => 'pencak silat',
            'pencak silat' => 'pencak silat',
            'marching band' => 'marching band',
            'computer club' => 'computer club',
            'panahan' => 'panahan',
        ];

        $predMap = [
            '4' => 'Sangat Baik',
            '3' => 'Baik',
            '2' => 'Cukup',
            '1' => 'Kurang',
            'sangat baik' => 'Sangat Baik',
            'baik' => 'Baik',
            'cukup' => 'Cukup',
            'kurang' => 'Kurang',
        ];

        $syncedExtraIdsByStudent = [];

        foreach ($tables['tabel_nilai_ekstra'] ?? [] as $row) {
            $pdId = trim((string) ($row['peserta_didik_id'] ?? ''));
            if (! isset($studentMap[$pdId])) {
                continue;
            }

            // PENTING: di e-Rapor, id_kelas_ekskul/ekskul_rombel_id adalah key ke tabel_kelas_ekskul
            $clubKey = trim((string) ($row['id_kelas_ekskul'] ?? $row['ekskul_rombel_id'] ?? ''));
            $rawName = $ekskulClassesById[$clubKey]
                ?? $ekskulClassesById[trim((string) ($row['id_ekstra'] ?? ''))]
                ?? $refEkstraById[trim((string) ($row['id_ekstra'] ?? ''))]
                ?? trim((string) ($row['nm_ekskul'] ?? ''));

            if ($rawName === '') {
                continue;
            }

            $norm = $this->normName($rawName);
            $matchedExtra = $localExtrasByNorm[$norm] ?? null;
            if (! $matchedExtra && isset($aliases[$norm]) && isset($localExtrasByNorm[$aliases[$norm]])) {
                $matchedExtra = $localExtrasByNorm[$aliases[$norm]];
            }
            if (! $matchedExtra) {
                foreach ($localExtrasByNorm as $localNorm => $extraModel) {
                    if ($localNorm !== '' && (str_contains($localNorm, $norm) || str_contains($norm, $localNorm))) {
                        $matchedExtra = $extraModel;
                        break;
                    }
                }
            }

            if (! $matchedExtra) {
                $summary['unmatched_extracurriculars'][$rawName] = true;

                continue;
            }

            $rawPred = strtolower(trim((string) ($row['nilai_ekstra'] ?? $row['nilai'] ?? '3')));
            $predicate = $predMap[$rawPred] ?? 'Baik';
            $desc = trim((string) ($row['deskripsi'] ?? $row['keterangan'] ?? ''));
            $studentId = $studentMap[$pdId];

            KurnasExtracurricularScore::updateOrCreate(
                [
                    'extracurricular_id' => $matchedExtra->id,
                    'student_id' => $studentId,
                    'academic_year_id' => $academicYearId,
                    'semester' => $semester,
                ],
                [
                    'predicate' => $predicate,
                    'description' => $desc !== '' ? $desc : null,
                ]
            );
            $syncedExtraIdsByStudent[$studentId][] = $matchedExtra->id;
            $summary['extracurriculars_synced']++;
        }

        // Bersihkan nilai ekskul usang untuk siswa yang daftar ekskul resminya telah ditarik otoritatif dari PDF Rapor
        foreach (array_keys($tables['_pdf_ekskul_pd_ids'] ?? []) as $pdId) {
            if (! isset($studentMap[$pdId])) {
                continue;
            }
            $studentId = $studentMap[$pdId];
            $keepIds = $syncedExtraIdsByStudent[$studentId] ?? [];
            $delQ = KurnasExtracurricularScore::where('student_id', $studentId)
                ->where('academic_year_id', $academicYearId)
                ->where('semester', $semester);
            if (! empty($keepIds)) {
                $delQ->whereNotIn('extracurricular_id', $keepIds);
            }
            $delQ->delete();
        }

        $summary['unmatched_extracurriculars'] = $this->normalizeSummaryLabelList($summary['unmatched_extracurriculars'] ?? []);
    }

    /**
     * Gabungkan daftar label unik secara aman baik dari array asosiatif [label => true] maupun list terindeks.
     *
     * @param  array<int|string, mixed>  $items
     * @return array<int, string>
     */
    protected function normalizeSummaryLabelList(array $items): array
    {
        $unique = [];
        foreach ($items as $k => $v) {
            $label = is_bool($v) ? (string) $k : (string) $v;
            if ($label !== '') {
                $unique[$label] = true;
            }
        }

        return array_keys($unique);
    }

    /**
     * Impor ketidakhadiran (S/I/A), catatan wali kelas, dan status kenaikan kelas/kelulusan.
     *
     * @param  array<string, array<int, array<string, mixed>>>  $tables
     * @param  array<string, int>  $studentMap
     * @param  Collection<int, Student>  $localStudentsById
     * @param  array<string, mixed>  $summary
     */
    protected function importHomeroomRecords(
        array $tables,
        array $studentMap,
        Collection $localStudentsById,
        int $academicYearId,
        string $semester,
        array &$summary
    ): void {
        $merged = [];

        foreach ($tables['tabel_kehadiran'] ?? [] as $row) {
            $pdId = trim((string) ($row['peserta_didik_id'] ?? ''));
            if (! isset($studentMap[$pdId])) {
                continue;
            }
            $merged[$pdId]['sick'] = (int) ($row['sakit'] ?? 0);
            $merged[$pdId]['permission'] = (int) ($row['izin'] ?? 0);
            $merged[$pdId]['absent'] = (int) ($row['alpa'] ?? $row['alpha'] ?? 0);
        }

        foreach ($tables['tabel_cat_wali'] ?? [] as $row) {
            $pdId = trim((string) ($row['peserta_didik_id'] ?? ''));
            if (! isset($studentMap[$pdId])) {
                continue;
            }
            $hasExplicitNote = ! empty($row['explicit']);
            $note = $hasExplicitNote
                ? trim((string) ($row['catatan'] ?? ''))
                : trim((string) ($row['catatan'] ?? ''), " \t\n\r\"'");
            if ($note !== '' || $hasExplicitNote) {
                $merged[$pdId]['note'] = $note !== '' ? $note : null;
                $merged[$pdId]['has_note'] = true;
            }
        }

        foreach ($tables['tabel_kenaikan'] ?? [] as $row) {
            $pdId = trim((string) ($row['peserta_didik_id'] ?? ''));
            if (! isset($studentMap[$pdId])) {
                continue;
            }
            $code = (string) ($row['status'] ?? $row['kenaikan'] ?? '');
            $merged[$pdId]['raw_status'] = $code;
            if (! empty($row['explicit'])) {
                $merged[$pdId]['has_status'] = true;
            }
        }

        foreach ($merged as $pdId => $data) {
            /** @var Student|null $student */
            $student = $localStudentsById->get($studentMap[$pdId]);
            if (! $student || ! $student->class_id) {
                continue;
            }

            $statusPromotion = null;
            if (isset($data['raw_status']) && $data['raw_status'] !== '') {
                $grade = strtoupper((string) ($student->schoolClass?->grade ?? 'XI'));
                $isPositive = in_array(strtolower((string) $data['raw_status']), ['1', '3', 'naik', 'lulus', 'naik kelas'], true);
                if ($grade === 'XII' || $grade === '12') {
                    $statusPromotion = $isPositive ? 'LULUS' : 'TIDAK_LULUS';
                } else {
                    $statusPromotion = $isPositive ? 'NAIK' : 'TINGGAL';
                }
            }

            $existing = KurnasHomeroomRecord::where([
                'school_class_id' => $student->class_id,
                'student_id' => $student->id,
                'semester' => $semester,
            ])->first();

            $noteToSave = ! empty($data['has_note'])
                ? $data['note']
                : ($existing?->note);
            $statusToSave = ! empty($data['has_status'])
                ? $statusPromotion
                : ($statusPromotion ?? $existing?->status_promotion);

            KurnasHomeroomRecord::updateOrCreate(
                [
                    'school_class_id' => $student->class_id,
                    'student_id' => $student->id,
                    'semester' => $semester,
                ],
                [
                    'academic_year_id' => $academicYearId,
                    'sick' => $data['sick'] ?? ($existing?->sick ?? 0),
                    'permission' => $data['permission'] ?? ($existing?->permission ?? 0),
                    'absent' => $data['absent'] ?? ($existing?->absent ?? 0),
                    'note' => $noteToSave,
                    'status_promotion' => $statusToSave,
                ]
            );
            $summary['homeroom_synced']++;
        }
    }

    protected function mapLegacyOr2025Predicate(string $raw, bool $to2025): string
    {
        $norm = strtolower(trim($raw));
        if ($to2025) {
            return match ($norm) {
                '4', 'sab', 'sangat berkembang', 'mahir' => 'Mahir',
                '3', 'bsh', 'berkembang sesuai harapan', 'cakap' => 'Cakap',
                default => 'Berkembang',
            };
        }

        return match ($norm) {
            '4', 'sab', 'sangat berkembang', 'mahir' => 'SAB',
            '2', 'sb', 'sedang berkembang' => 'SB',
            '1', 'mb', 'mulai berkembang', 'berkembang' => 'MB',
            default => 'BSH',
        };
    }

    /**
     * @param  array<string, string>  $cookies
     * @param  array<string, mixed>  $form
     * @param  array<string, string>  $extraHeaders
     */
    protected function requestWithCookies(
        string $method,
        string $url,
        array &$cookies,
        array $form = [],
        array $extraHeaders = [],
        int $timeout = 45
    ): Response {
        $response = $this->dispatchHttpRequest($method, $url, $cookies, $form, $extraHeaders, $timeout);
        $this->mergeCookies($cookies, $response);

        // Tangani header Refresh: 0;url=... khas CodeIgniter e-Rapor
        $refreshHeader = $response->header('Refresh');
        if ($refreshHeader !== '' && preg_match('/url=(.+)$/i', $refreshHeader, $match)) {
            $nextUrl = trim($match[1]);
            $followResp = $this->dispatchHttpRequest('GET', $nextUrl, $cookies, [], $extraHeaders, $timeout);
            $this->mergeCookies($cookies, $followResp);

            return $followResp;
        }

        return $response;
    }

    /**
     * @param  array<string, string>  $cookies
     * @param  array<string, mixed>  $form
     * @param  array<string, string>  $extraHeaders
     */
    protected function dispatchHttpRequest(
        string $method,
        string $url,
        array $cookies,
        array $form,
        array $extraHeaders,
        int $timeout
    ): Response {
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $client = $this->makeClient($cookies, $extraHeaders, $timeout);

            try {
                return match (strtoupper($method)) {
                    'POST' => $client->asForm()->post($url, $form),
                    default => $client->get($url),
                };
            } catch (ConnectionException $e) {
                $raw = $e->getMessage();
                $isDnsError = stripos($raw, 'Could not resolve host') !== false
                    || stripos($raw, 'getaddrinfo') !== false;
                if ($isDnsError || $attempt >= 3) {
                    throw $this->wrapConnectionException($e, $url);
                }
                usleep($attempt * 450000);
            }
        }

        throw new RuntimeException("Gagal terhubung ke server e-Rapor ({$url}).");
    }

    protected function wrapConnectionException(ConnectionException $e, string $url): RuntimeException
    {
        $raw = $e->getMessage();
        $host = (string) (parse_url($url, PHP_URL_HOST) ?: $url);

        if (stripos($raw, 'Could not resolve host') !== false || stripos($raw, 'getaddrinfo') !== false) {
            return new RuntimeException(
                "Domain web e-Rapor '{$host}' tidak ditemukan di DNS (NXDOMAIN). Pastikan domain sudah mengarah ke server e-Rapor atau gunakan server aktif."
            );
        }

        return new RuntimeException("Gagal terhubung ke server e-Rapor ({$host}): {$raw}", 0, $e);
    }

    /**
     * @param  array<string, string>  $cookies
     * @param  array<string, string>  $extraHeaders
     */
    protected function makeClient(array $cookies, array $extraHeaders, int $timeout): PendingRequest
    {
        $headers = array_merge([
            'User-Agent' => 'SIS-SMA1LE-KurnasSync/1.0',
        ], $extraHeaders);

        if (! empty($cookies)) {
            $pairs = [];
            foreach ($cookies as $k => $v) {
                $pairs[] = "{$k}={$v}";
            }
            $headers['Cookie'] = implode('; ', $pairs);
        }

        return Http::connectTimeout(min($timeout, 25))
            ->timeout($timeout)
            ->withoutVerifying()
            ->withHeaders($headers);
    }

    /**
     * @param  array<string, string>  $cookies
     */
    protected function mergeCookies(array &$cookies, Response $response): void
    {
        $rawHeaders = $response->headers();
        foreach ($rawHeaders as $key => $values) {
            if (strtolower((string) $key) !== 'set-cookie') {
                continue;
            }
            foreach ((array) $values as $headerLine) {
                $firstPart = explode(';', (string) $headerLine)[0];
                $eqPos = strpos($firstPart, '=');
                if ($eqPos !== false) {
                    $name = trim(substr($firstPart, 0, $eqPos));
                    $value = trim(substr($firstPart, $eqPos + 1));
                    if ($name !== '' && strtolower($value) !== 'deleted') {
                        $cookies[$name] = $value;
                    }
                }
            }
        }
    }

    /**
     * @return array<string, string>
     */
    protected function parseSelectOptions(string $html, string $selectId): array
    {
        if (! preg_match('/<select[^>]*id=["\']'.preg_quote($selectId, '/').'["\'][^>]*>(.*?)<\/select>/is', $html, $selectMatch)) {
            return [];
        }

        $options = [];
        if (preg_match_all('/<option[^>]*value=["\']([^"\']*)["\'][^>]*>(.*?)<\/option>/is', $selectMatch[1], $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $val = trim($m[1]);
                $label = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES, 'UTF-8'));
                if ($val !== '') {
                    $options[$val] = $label;
                }
            }
        }

        return $options;
    }

    /**
     * @return array{by_nisn: array<string, int>, by_nis: array<string, int>, by_name: array<string, int>}
     */
    protected function buildMasterStudentLookup(?int $schoolClassId): array
    {
        $query = Student::query();
        if ($schoolClassId) {
            $query->where('class_id', $schoolClassId);
        }

        $lookup = ['by_nisn' => [], 'by_nis' => [], 'by_name' => []];
        foreach ($query->get(['id', 'nisn', 'nis', 'name']) as $student) {
            $nisn = $this->normId((string) ($student->nisn ?? ''));
            if ($nisn !== '') {
                $lookup['by_nisn'][$nisn] = $student->id;
                $lookup['by_nisn'][ltrim($nisn, '0')] = $student->id;
            }
            $nis = $this->normId((string) ($student->nis ?? ''));
            if ($nis !== '') {
                $lookup['by_nis'][$nis] = $student->id;
            }
            $name = $this->normName((string) $student->name);
            if ($name !== '') {
                $lookup['by_name'][$name] = $student->id;
            }
        }

        return $lookup;
    }

    protected function normId(string $value): string
    {
        return strtolower(preg_replace('/\s+/', '', trim($value)) ?? '');
    }

    protected function normName(string $value): string
    {
        $clean = preg_replace('/[^a-z0-9\s]+/', ' ', strtolower(trim($value))) ?? '';

        return trim(preg_replace('/\s+/', ' ', $clean) ?? '');
    }
}
