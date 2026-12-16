<?php

namespace App\Services;

use App\Models\CourseClass;
use App\Models\Extracurricular;
use App\Models\KurnasCocurricularProject;
use App\Models\KurnasCocurricularScore;
use App\Models\KurnasCourseScore;
use App\Models\KurnasExtracurricularScore;
use App\Models\KurnasHomeroomRecord;
use App\Models\KurnasSetting;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Support\PurePhpZip;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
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
            $schoolClassId
        );

        $summary = [
            'remote_url' => $baseUrl,
            'remote_semester' => $session['semester'],
            'erapor_version' => $session['version'] ?? 'legacy',
            'school_name' => $session['school_name'],
            'matched_students' => 0,
            'unmatched_students' => 0,
            'scores_synced' => 0,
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

        $localStudentsById = Student::whereIn('id', array_values($remoteStudentMap['matched']))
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
            &$summary
        ): void {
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
        ?int $schoolClassId = null
    ): array {
        if ($eraporVersion === '2025.1') {
            return $this->extractTablesFrom2025Leger($baseUrl, $cookies, $schoolClassId);
        }

        $prefillResp = $this->requestWithCookies('POST', "{$baseUrl}/backup_file/backup_prefill", $cookies, [
            'semester' => $semester,
            'nm_semester' => $semesterLabel,
        ], ['X-Requested-With' => 'XMLHttpRequest']);
        $this->mergeCookies($cookies, $prefillResp);

        $body = $prefillResp->body();
        if (! preg_match('/backup\/[^\s"\'<>]+\.fbr/i', $body, $match)) {
            if ($prefillResp->status() === 404) {
                return $this->extractTablesFrom2025Leger($baseUrl, $cookies, $schoolClassId);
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
     * Ekstrak siswa, nilai mapel, dan ketidakhadiran dari Leger Excel e-Rapor SMA v2025.1
     * (/data_mapel + /leger_kelas + POST /download_leger -> .xlsx).
     *
     * @param  array<string, string>  $cookies
     * @return array<string, array<int, array<string, mixed>>>
     */
    protected function extractTablesFrom2025Leger(
        string $baseUrl,
        array &$cookies,
        ?int $schoolClassId = null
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
            'tabel_kehadiran' => [],
        ];

        $registeredMapels = [];
        $seenStudents = [];

        foreach ($kelasOptions as $kelasUuid => $kelasName) {
            $dlResp = $this->requestWithCookies(
                'POST',
                "{$baseUrl}/download_leger",
                $cookies,
                ['idkelas' => $kelasUuid],
                [
                    'X-Requested-With' => 'XMLHttpRequest',
                    'Referer' => "{$baseUrl}/leger_kelas",
                ],
                60
            );
            $this->mergeCookies($cookies, $dlResp);

            $relPath = trim(str_replace('\\/', '/', trim($dlResp->body())), " \t\n\r\0\x0B\"'");
            if ($relPath === '' || ! str_contains(strtolower($relPath), '.xlsx')) {
                continue;
            }

            $encodedSegments = array_map('rawurlencode', explode('/', ltrim($relPath, '/')));
            $xlsxUrl = "{$baseUrl}/".implode('/', $encodedSegments);
            $xlsxResp = $this->requestWithCookies('GET', $xlsxUrl, $cookies, [], ['Referer' => "{$baseUrl}/leger_kelas"], 60);
            if (! $xlsxResp->successful() || ! str_starts_with($xlsxResp->body(), 'PK')) {
                continue;
            }

            $this->parse2025LegerXlsxIntoTables(
                $xlsxResp->body(),
                $mapelCatalog,
                $tables,
                $registeredMapels,
                $seenStudents
            );
        }

        if (empty($tables['tabel_siswa'])) {
            throw new RuntimeException('Tidak ada data siswa atau file Leger (.xlsx) yang dapat dibaca dari web e-Rapor v2025.1.');
        }

        return $tables;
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

            $studentKey = $nisn !== '' ? 'nisn:'.$nisn : ($nis !== '' ? 'nis:'.$nis : 'name:'.$this->normName($name));
            if (! isset($seenStudents[$studentKey])) {
                $pdId = 'leger-'.(count($seenStudents) + 1);
                $seenStudents[$studentKey] = $pdId;
                $tables['tabel_siswa'][] = [
                    'peserta_didik_id' => $pdId,
                    'nisn' => $nisn,
                    'nis' => $nis,
                    'nm_siswa' => $name,
                ];
            }
            $pdId = $seenStudents[$studentKey];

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
        $subjectAliases = [
            'matematika (umum)' => 'matematika',
            'muatan lokal bahasa sunda' => 'bahasa dan sastra sunda',
            'pendidikan jasmani, olahraga, dan kesehatan' => 'pendidikan jasmani olahraga dan kesehatan pjok',
            'prakarya dan kewirausahaan' => 'prakarya dan kewirausahaan pkwu',
            'bahasa arab' => 'bahasa asing pilihan arab',
            'sejarah indonesia' => 'sejarah',
        ];
        $localSubjectsByNorm = [];
        foreach ($localSubjects as $sub) {
            $localSubjectsByNorm[$this->normName($sub->name)] = $sub;
        }

        $resolveLocalSubject = function (string $remoteMapelId, ?string $inlineName = null) use (
            $mapelNamesById,
            $localSubjectsByNorm,
            $subjectAliases,
            &$summary
        ): ?Subject {
            $rawName = trim((string) ($inlineName ?: ($mapelNamesById[$remoteMapelId] ?? '')));
            if ($rawName === '') {
                return null;
            }
            $norm = $this->normName($rawName);
            if (isset($localSubjectsByNorm[$norm])) {
                return $localSubjectsByNorm[$norm];
            }
            $lowerRaw = strtolower($rawName);
            $aliased = $subjectAliases[$lowerRaw] ?? $subjectAliases[$norm] ?? null;
            if ($aliased !== null && isset($localSubjectsByNorm[$aliased])) {
                return $localSubjectsByNorm[$aliased];
            }
            foreach ($localSubjectsByNorm as $subNorm => $subModel) {
                if ($subNorm !== '' && (str_contains($subNorm, $norm) || str_contains($norm, $subNorm))) {
                    return $subModel;
                }
            }
            $summary['unmatched_subjects'][$rawName] = true;

            return null;
        };

        $descByKey = [];
        foreach ($tables['tabel_deskripsi'] ?? [] as $d) {
            $pdId = trim((string) ($d['peserta_didik_id'] ?? ''));
            $mapelId = trim((string) ($d['mata_pelajaran_id'] ?? ''));
            if ($pdId === '' || $mapelId === '') {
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
                $descByKey["{$pdId}|{$mapelId}"] = rtrim($joined, '.').'.';
            }
        }

        $courseClassCache = [];
        $fallbackTeacherId = Teacher::query()->orderBy('id')->value('id');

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

            $subject = $resolveLocalSubject($mapelId, $row['nm_mapel'] ?? null);
            if (! $subject) {
                continue;
            }

            $rawScore = $row['nilai_peng'] ?? $row['nilai_ket'] ?? $row['nilai_akhir'] ?? $row['nilai'] ?? null;
            if (! is_numeric($rawScore)) {
                continue;
            }
            $scoreVal = round((float) $rawScore, 2);

            $ccKey = "{$student->class_id}|{$subject->id}|{$academicYearId}";
            if (! isset($courseClassCache[$ccKey])) {
                $cc = CourseClass::where('class_id', $student->class_id)
                    ->where('subject_id', $subject->id)
                    ->where('academic_year_id', $academicYearId)
                    ->first();

                if (! $cc && $fallbackTeacherId) {
                    $cc = CourseClass::create([
                        'subject_id' => $subject->id,
                        'class_id' => $student->class_id,
                        'teacher_id' => $fallbackTeacherId,
                        'academic_year_id' => $academicYearId,
                        'kktp' => 75,
                        'is_active' => true,
                    ]);
                }
                $courseClassCache[$ccKey] = $cc;
            }

            /** @var CourseClass|null $courseClass */
            $courseClass = $courseClassCache[$ccKey];
            if (! $courseClass) {
                continue;
            }

            $desc = $descByKey["{$pdId}|{$mapelId}"] ?? '';

            KurnasCourseScore::updateOrCreate(
                [
                    'course_class_id' => $courseClass->id,
                    'student_id' => $student->id,
                    'semester' => $semester,
                ],
                [
                    'academic_year_id' => $academicYearId,
                    'score' => $scoreVal,
                    'full_description' => $desc !== '' ? $desc : null,
                    'optimal_description' => $desc !== '' ? $desc : null,
                ]
            );
            $summary['scores_synced']++;
        }

        $summary['unmatched_subjects'] = array_keys($summary['unmatched_subjects']);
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
            foreach ($activities2025 as $act) {
                $idAct = (string) ($act['id_kokurikuler'] ?? $act['id'] ?? '');
                $title = trim((string) ($act['nama_kegiatan'] ?? $act['judul'] ?? 'Kegiatan Kokurikuler'));
                $theme = trim((string) ($act['tema'] ?? $title));
                $project = KurnasCocurricularProject::firstOrCreate(
                    [
                        'academic_year_id' => $academicYearId,
                        'semester' => $semester,
                        'title' => $title,
                    ],
                    [
                        'grade' => 'Semua',
                        'fase' => 'E/F',
                        'theme' => $theme,
                        'description' => trim((string) ($act['deskripsi'] ?? '')),
                        'target_dimensions' => array_keys(KurnasCocurricularProject::GRADUATE_DIMENSIONS_2025),
                    ]
                );
                if ($idAct !== '') {
                    $projectMap[$idAct] = $project;
                }
                $summary['cocurricular_projects_synced']++;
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
            'seni tari dks art' => 'dks art dekorasi seni',
            'volleyball' => 'volley ball',
            'ikatan remaja mesjid irma' => 'ikatan remaja masjid irma',
            'pmr' => 'palang merah remaja pmr',
            'seni musik modern band' => 'band',
            'english club' => 'english club',
            'paskibra' => 'paskibra',
            'pramuka' => 'pramuka',
            'futsal' => 'futsal',
            'karate' => 'karate',
            'silat' => 'pencak silat',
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

            KurnasExtracurricularScore::updateOrCreate(
                [
                    'extracurricular_id' => $matchedExtra->id,
                    'student_id' => $studentMap[$pdId],
                    'academic_year_id' => $academicYearId,
                    'semester' => $semester,
                ],
                [
                    'predicate' => $predicate,
                    'description' => $desc !== '' ? $desc : null,
                ]
            );
            $summary['extracurriculars_synced']++;
        }

        $summary['unmatched_extracurriculars'] = array_keys($summary['unmatched_extracurriculars']);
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
            $note = trim((string) ($row['catatan'] ?? ''), " \t\n\r\"'");
            if ($note !== '') {
                $merged[$pdId]['note'] = $note;
            }
        }

        foreach ($tables['tabel_kenaikan'] ?? [] as $row) {
            $pdId = trim((string) ($row['peserta_didik_id'] ?? ''));
            if (! isset($studentMap[$pdId])) {
                continue;
            }
            $code = (string) ($row['status'] ?? $row['kenaikan'] ?? '');
            $merged[$pdId]['raw_status'] = $code;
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
                    'note' => $data['note'] ?? $existing?->note,
                    'status_promotion' => $statusPromotion ?? $existing?->status_promotion,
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
        $client = $this->makeClient($cookies, $extraHeaders, $timeout);

        try {
            return match (strtoupper($method)) {
                'POST' => $client->asForm()->post($url, $form),
                default => $client->get($url),
            };
        } catch (ConnectionException $e) {
            throw $this->wrapConnectionException($e, $url);
        }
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

        return Http::timeout($timeout)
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
