<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

#[Signature('git:sync {--push-only : Hanya push commit lokal yang belum terkirim ke GitHub tanpa auto-commit} {--dry-run : Tampilkan kandidat file tanpa melakukan commit atau push} {--install-hook : Pasang atau perbarui git hook post-commit otomatis} {--all : Sertakan file baru di luar direktori sumber standar (tetap memblokir file sensitif/sementara)} {--message= : Pesan commit kustom}')]
#[Description('Otomatisasi sinkronisasi aman (validasi PHP, commit selektif, pull rebase, dan push TLS OpenSSL) ke GitHub.')]
class GitSyncCommand extends Command
{
    /**
     * Direktori sumber aman untuk auto-stage file baru.
     *
     * @var array<int, string>
     */
    private const SAFE_UNTRACKED_PREFIXES = [
        'app/',
        'bootstrap/',
        'config/',
        'database/migrations/',
        'database/seeders/',
        'database/factories/',
        'resources/',
        'routes/',
        'tests/',
        'docs/',
        '.ai/',
    ];

    /**
     * Berkas root spesifik yang aman di-auto-stage.
     *
     * @var array<int, string>
     */
    private const SAFE_ROOT_FILES = [
        '.gitattributes',
        '.gitignore',
        'AGENTS.md',
        'CLAUDE.md',
        'composer.json',
        'composer.lock',
        'package.json',
        'phpunit.xml',
        'public/build/manifest.json',
    ];

    /**
     * Prefix direktori yang tidak pernah disentuh sinkronisasi otomatis.
     *
     * @var array<int, string>
     */
    private const BLOCKED_PREFIXES = [
        '.git/',
        'vendor/',
        'node_modules/',
        'storage/',
        'scratch_backup/',
        'public/storage/',
    ];

    /**
     * Berkas sensitif atau sementara yang diblokir dari sinkronisasi otomatis.
     *
     * @var array<int, string>
     */
    private const BLOCKED_EXACT_PATHS = [
        '.env',
        '.env.backup',
        '.env.production',
        'public/hot',
        'backup_restore_erapor.html',
        'dashboard_erapor.html',
        'erapor_cookie.txt',
        'erapor_routes.txt',
        'login_test.php',
        'data.txt',
        'default.php',
        'count',
        'name',
        'nip',
        'nuptk',
        'homeroom_teacher_id',
    ];

    /**
     * Ekstensi berkas yang diblokir dari sinkronisasi otomatis.
     *
     * @var array<int, string>
     */
    private const BLOCKED_EXTENSIONS = [
        'log',
        'sql',
        'zip',
        'rar',
        '7z',
        'enc',
        'bak',
        'tmp',
        'swp',
    ];

    /**
     * Jalankan perintah sinkronisasi GitHub.
     */
    public function handle(): int
    {
        $repoPath = $this->resolveRepoPath();

        if (! File::exists($repoPath.'/.git')) {
            $this->error('Direktori .git tidak ditemukan pada '.$repoPath);

            return self::FAILURE;
        }

        if ((bool) $this->option('install-hook')) {
            return $this->installPostCommitHook($repoPath);
        }

        $lockHandle = $this->acquireSyncLock($repoPath);
        if ($lockHandle === null) {
            $this->warn('Proses git:sync lain sedang berjalan; eksekusi dilewati.');
            $this->appendSyncLog($repoPath, 'SKIP: Proses git:sync lain sedang memegang lock.');

            return self::SUCCESS;
        }

        try {
            return $this->executeSyncWorkflow($repoPath);
        } finally {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    /**
     * Mem-parsing output `git status --porcelain=v1 -z -uall`.
     *
     * @return array<int, array{status: string, path: string}>
     */
    public static function parsePorcelainStatus(string $rawOutput): array
    {
        if ($rawOutput === '') {
            return [];
        }

        $tokens = explode("\0", $rawOutput);
        $entries = [];
        $total = count($tokens);

        for ($i = 0; $i < $total; $i++) {
            $token = $tokens[$i];
            if ($token === '' || strlen($token) < 4) {
                continue;
            }

            $status = substr($token, 0, 2);
            $path = str_replace('\\', '/', substr($token, 3));

            $entries[] = [
                'status' => $status,
                'path' => $path,
            ];

            if (str_contains($status, 'R') || str_contains($status, 'C')) {
                $i++;
            }
        }

        return $entries;
    }

    /**
     * Menyaring entri git status menjadi daftar path yang aman untuk auto-commit.
     *
     * @param  array<int, array{status: string, path: string}>  $entries
     * @param  array<int, string>|null  $referencedBuildAssets
     * @return array<int, string>
     */
    public static function filterAutoSyncCandidates(
        array $entries,
        bool $includeAll = false,
        ?array $referencedBuildAssets = null,
    ): array {
        $selected = [];

        foreach ($entries as $entry) {
            $status = $entry['status'];
            $path = self::normalizeRepoPath($entry['path']);

            if ($path === '' || self::hasBlockedStatus($status) || self::isBlockedPath($path, $referencedBuildAssets)) {
                continue;
            }

            if ($status === '??' && ! $includeAll && ! self::isSafeUntrackedPath($path, $referencedBuildAssets)) {
                continue;
            }

            $selected[] = $path;
        }

        return array_values(array_unique($selected));
    }

    /**
     * Mengeksekusi seluruh alur sync aman (TLS check, commit selektif, rebase, push).
     */
    private function executeSyncWorkflow(string $repoPath): int
    {
        if ($this->isGitOperationInProgress($repoPath)) {
            $this->warn('Operasi merge/rebase/cherry-pick Git sedang berlangsung; sinkronisasi ditunda.');
            $this->appendSyncLog($repoPath, 'SKIP: Operasi merge/rebase sedang berlangsung.');

            return self::SUCCESS;
        }

        $this->ensureRepoTlsBackend($repoPath);

        $branchResult = $this->runGit($repoPath, ['rev-parse', '--abbrev-ref', 'HEAD']);
        if (! $branchResult['ok']) {
            $this->error('Gagal mendeteksi branch Git aktif: '.$branchResult['error']);
            $this->appendSyncLog($repoPath, 'ERROR branch: '.$branchResult['error']);

            return self::FAILURE;
        }

        $branch = trim($branchResult['output']);
        if ($branch === '' || $branch === 'HEAD') {
            $this->warn('HEAD dalam kondisi detached; sinkronisasi ke remote dilewati.');

            return self::SUCCESS;
        }

        $isDryRun = (bool) $this->option('dry-run');
        $pushOnly = (bool) $this->option('push-only');
        $includeAll = (bool) $this->option('all');

        if (! $pushOnly) {
            $statusResult = $this->runGit($repoPath, ['status', '--porcelain=v1', '-z', '-uall']);
            if (! $statusResult['ok']) {
                $this->error('Gagal membaca status Git: '.$statusResult['error']);

                return self::FAILURE;
            }

            $entries = self::parsePorcelainStatus($statusResult['raw_output']);
            $buildAssets = $this->readManifestBuildAssets($repoPath);
            $candidates = self::filterAutoSyncCandidates($entries, $includeAll, $buildAssets);

            if (! empty($candidates)) {
                $this->info('Kandidat perubahan untuk auto-sync ('.count($candidates).' file):');
                foreach ($candidates as $candidate) {
                    $this->line('  + '.$candidate);
                }

                if (! $isDryRun) {
                    $commitExit = $this->stageLintAndCommit($repoPath, $candidates);
                    if ($commitExit !== self::SUCCESS) {
                        return $commitExit;
                    }
                }
            } else {
                $this->line('Tidak ada perubahan baru yang memenuhi kriteria auto-commit.');
            }
        }

        if ($isDryRun) {
            $this->info('[DRY RUN] Simulasi selesai tanpa commit atau push.');

            return self::SUCCESS;
        }

        return $this->syncWithRemote($repoPath, $branch);
    }

    /**
     * Memeriksa sintaks PHP, men-stage kandidat, dan membuat commit lokal.
     *
     * @param  array<int, string>  $candidates
     */
    private function stageLintAndCommit(string $repoPath, array $candidates): int
    {
        $phpFiles = array_values(array_filter(
            $candidates,
            fn (string $path): bool => str_ends_with(strtolower($path), '.php') && File::exists($repoPath.'/'.$path)
        ));

        foreach ($phpFiles as $phpFile) {
            $lintProcess = new Process([$this->resolveCliPhpBinary(), '-l', $phpFile], $repoPath, null, null, 30);
            $lintProcess->run();
            if (! $lintProcess->isSuccessful()) {
                $errorMessage = trim($lintProcess->getErrorOutput().' '.$lintProcess->getOutput());
                $this->error("Sinkronisasi dibatalkan: error sintaks PHP pada {$phpFile}: {$errorMessage}");
                $this->appendSyncLog($repoPath, "ABORT PHP LINT [{$phpFile}]: {$errorMessage}");

                return self::FAILURE;
            }
        }

        $addResult = $this->runGit($repoPath, array_merge(['add', '--'], $candidates));
        if (! $addResult['ok']) {
            $this->error('Gagal git add: '.$addResult['error']);
            $this->appendSyncLog($repoPath, 'ERROR git add: '.$addResult['error']);

            return self::FAILURE;
        }

        $diffCached = $this->runGit($repoPath, ['diff', '--cached', '--quiet']);
        if ($diffCached['exit_code'] === 0) {
            return self::SUCCESS;
        }

        $customMessage = trim((string) ($this->option('message') ?? ''));
        $commitMessage = $customMessage !== ''
            ? $customMessage
            : $this->buildCommitMessage($candidates);

        $commitResult = $this->runGit(
            $repoPath,
            ['commit', '-m', $commitMessage],
            ['SISSMA1LE_SKIP_AUTO_PUSH' => '1']
        );

        if (! $commitResult['ok']) {
            $this->error('Gagal membuat commit otomatis: '.$commitResult['error']);
            $this->appendSyncLog($repoPath, 'ERROR git commit: '.$commitResult['error']);

            return self::FAILURE;
        }

        $this->info('Commit otomatis dibuat: '.$commitMessage);
        $this->appendSyncLog($repoPath, 'COMMIT: '.$commitMessage.' ('.count($candidates).' files)');

        return self::SUCCESS;
    }

    /**
     * Mengambil perubahan remote (rebase aman bila perlu) dan melakukan push ke GitHub.
     */
    private function syncWithRemote(string $repoPath, string $branch): int
    {
        $remoteCheck = $this->runGit($repoPath, ['remote', 'get-url', 'origin']);
        if (! $remoteCheck['ok']) {
            $this->warn('Remote origin tidak ditemukan; push dilewati.');

            return self::SUCCESS;
        }

        $fetchResult = $this->runGit($repoPath, ['fetch', 'origin', $branch]);
        if (! $fetchResult['ok']) {
            $this->error('Gagal terhubung ke GitHub saat fetch: '.$fetchResult['error']);
            $this->appendSyncLog($repoPath, 'ERROR fetch: '.$fetchResult['error']);

            return self::FAILURE;
        }

        $hasRemoteBranch = $this->runGit($repoPath, ['rev-parse', '--verify', "origin/{$branch}"])['ok'];
        $aheadCount = 0;
        $behindCount = 0;

        if ($hasRemoteBranch) {
            $revResult = $this->runGit($repoPath, ['rev-list', '--left-right', '--count', "origin/{$branch}...HEAD"]);
            if ($revResult['ok']) {
                $parts = preg_split('/\s+/', trim($revResult['output']));
                $behindCount = (int) ($parts[0] ?? 0);
                $aheadCount = (int) ($parts[1] ?? 0);
            }
        } else {
            $aheadCount = 1;
        }

        if ($behindCount > 0) {
            $pullResult = $this->runGit($repoPath, ['pull', '--rebase', '--autostash', 'origin', $branch]);
            if (! $pullResult['ok']) {
                $this->runGit($repoPath, ['rebase', '--abort']);
                $this->error('Konflik saat rebase dari remote GitHub; rebase dibatalkan demi keamanan: '.$pullResult['error']);
                $this->appendSyncLog($repoPath, 'ABORT pull --rebase: '.$pullResult['error']);

                return self::FAILURE;
            }
        }

        if ($aheadCount === 0 && $hasRemoteBranch) {
            $this->line("Branch {$branch} sudah sinkron dengan GitHub (origin/{$branch}).");

            return self::SUCCESS;
        }

        $pushResult = $this->runGit($repoPath, ['push', '-u', 'origin', $branch]);
        if (! $pushResult['ok']) {
            $this->error('Gagal push ke GitHub: '.$pushResult['error']);
            $this->appendSyncLog($repoPath, 'ERROR push: '.$pushResult['error']);

            return self::FAILURE;
        }

        $this->info("Berhasil update & push branch {$branch} ke GitHub (origin).");
        $this->appendSyncLog($repoPath, "PUSH OK: origin/{$branch} (ahead={$aheadCount}, behind={$behindCount})");

        return self::SUCCESS;
    }

    /**
     * Memasang hook `.git/hooks/post-commit` agar setiap commit manual otomatis ter-push.
     */
    private function installPostCommitHook(string $repoPath): int
    {
        $hooksDir = $repoPath.'/.git/hooks';
        File::ensureDirectoryExists($hooksDir);

        $hookPath = $hooksDir.'/post-commit';
        $hookContent = implode("\n", [
            '#!/bin/sh',
            '# Otomatis push setiap commit lokal ke GitHub (dipasang oleh php artisan git:sync --install-hook).',
            'if [ "${SISSMA1LE_SKIP_AUTO_PUSH:-0}" = "1" ]; then',
            '    exit 0',
            'fi',
            '',
            'GIT_DIR=$(git rev-parse --git-dir 2>/dev/null) || exit 0',
            'if [ -d "$GIT_DIR/rebase-merge" ] || [ -d "$GIT_DIR/rebase-apply" ] || [ -f "$GIT_DIR/MERGE_HEAD" ]; then',
            '    exit 0',
            'fi',
            '',
            'BRANCH=$(git rev-parse --abbrev-ref HEAD 2>/dev/null)',
            'if [ -z "$BRANCH" ] || [ "$BRANCH" = "HEAD" ]; then',
            '    exit 0',
            'fi',
            '',
            'if ! git remote get-url origin >/dev/null 2>&1; then',
            '    exit 0',
            'fi',
            '',
            'LOG_FILE="storage/logs/git-autosync.log"',
            'mkdir -p storage/logs',
            'TS=$(date "+%Y-%m-%d %H:%M:%S")',
            'echo "[$TS] [post-commit] Auto-push origin/$BRANCH..." >> "$LOG_FILE"',
            'if git -c http.sslBackend=openssl push -u origin "$BRANCH" >> "$LOG_FILE" 2>&1; then',
            '    echo "[Git Auto-Sync] Commit berhasil dikirim otomatis ke origin/$BRANCH."',
            'else',
            '    echo "[Git Auto-Sync] Peringatan: push otomatis ke origin/$BRANCH gagal. Cek storage/logs/git-autosync.log." >&2',
            'fi',
            'exit 0',
            '',
        ]);

        File::put($hookPath, $hookContent);
        @chmod($hookPath, 0755);

        $this->ensureRepoTlsBackend($repoPath);
        $this->info('Hook post-commit otomatis berhasil dipasang di '.$hookPath);
        $this->appendSyncLog($repoPath, 'HOOK INSTALLED: .git/hooks/post-commit + http.sslBackend=openssl');

        return self::SUCCESS;
    }

    /**
     * Memastikan konfigurasi git lokal memakai OpenSSL agar terhindar dari galat schannel SEC_E_UNTRUSTED_ROOT.
     */
    private function ensureRepoTlsBackend(string $repoPath): void
    {
        $current = $this->runGit($repoPath, ['config', '--local', '--get', 'http.sslBackend']);
        if (! $current['ok'] || trim($current['output']) !== 'openssl') {
            $this->runGit($repoPath, ['config', '--local', 'http.sslBackend', 'openssl']);
        }
    }

    /**
     * Memastikan hanya satu proses git:sync yang berjalan pada satu waktu.
     *
     * @return resource|null
     */
    private function acquireSyncLock(string $repoPath)
    {
        $lockDir = $repoPath.'/storage/framework';
        File::ensureDirectoryExists($lockDir);

        $handle = @fopen($lockDir.'/git-sync.lock', 'c+');
        if ($handle === false) {
            return null;
        }

        if (! flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);

            return null;
        }

        return $handle;
    }

    /**
     * Memeriksa apakah status mengandung penghapusan atau konflik merge.
     */
    private static function hasBlockedStatus(string $status): bool
    {
        if (str_contains($status, 'D') || str_contains($status, 'U')) {
            return true;
        }

        return in_array($status, ['AA', 'AU', 'UA', 'UD', 'DU'], true);
    }

    /**
     * Memeriksa apakah path termasuk berkas sensitif, sementara, atau build yatim.
     *
     * @param  array<int, string>|null  $referencedBuildAssets
     */
    private static function isBlockedPath(string $path, ?array $referencedBuildAssets): bool
    {
        $normalized = self::normalizeRepoPath($path);
        $lower = strtolower($normalized);
        $basename = basename($lower);

        foreach (self::BLOCKED_PREFIXES as $prefix) {
            if (str_starts_with($lower, $prefix)) {
                return true;
            }
        }

        if (in_array($lower, self::BLOCKED_EXACT_PATHS, true)) {
            return true;
        }

        if (str_starts_with($basename, '.env') && $basename !== '.env.example') {
            return true;
        }

        if (str_contains($basename, 'cookie') && str_ends_with($basename, '.txt')) {
            return true;
        }

        $extension = pathinfo($lower, PATHINFO_EXTENSION);
        if ($extension !== '' && in_array($extension, self::BLOCKED_EXTENSIONS, true)) {
            return true;
        }

        if (str_starts_with($lower, 'public/build/assets/')) {
            if ($referencedBuildAssets === null) {
                return true;
            }

            $lowerReferenced = array_map(fn (string $asset): string => strtolower($asset), $referencedBuildAssets);

            return ! in_array($lower, $lowerReferenced, true);
        }

        return false;
    }

    /**
     * Menormalkan separator path dan awalan "./" tanpa memotong titik pada nama berkas/folder.
     */
    private static function normalizeRepoPath(string $path): string
    {
        $normalized = str_replace('\\', '/', $path);
        while (str_starts_with($normalized, './')) {
            $normalized = substr($normalized, 2);
        }

        return ltrim($normalized, '/');
    }

    /**
     * Memeriksa apakah berkas baru (untracked) berada dalam cakupan sumber aplikasi standar.
     *
     * @param  array<int, string>|null  $referencedBuildAssets
     */
    private static function isSafeUntrackedPath(string $path, ?array $referencedBuildAssets): bool
    {
        $normalized = self::normalizeRepoPath($path);

        if (in_array($normalized, self::SAFE_ROOT_FILES, true)) {
            return true;
        }

        if ($referencedBuildAssets !== null && in_array($normalized, $referencedBuildAssets, true)) {
            return true;
        }

        foreach (self::SAFE_UNTRACKED_PREFIXES as $prefix) {
            if (str_starts_with($normalized, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Membaca daftar aset aktif di public/build/manifest.json.
     *
     * @return array<int, string>
     */
    private function readManifestBuildAssets(string $repoPath): array
    {
        $manifestPath = $repoPath.'/public/build/manifest.json';
        if (! File::exists($manifestPath)) {
            return [];
        }

        $decoded = json_decode((string) File::get($manifestPath), true);
        if (! is_array($decoded)) {
            return [];
        }

        $assets = [];
        foreach ($decoded as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            if (! empty($entry['file']) && is_string($entry['file'])) {
                $assets[] = 'public/build/'.ltrim($entry['file'], '/');
            }

            foreach (['css', 'assets'] as $listKey) {
                if (! empty($entry[$listKey]) && is_array($entry[$listKey])) {
                    foreach ($entry[$listKey] as $item) {
                        if (is_string($item) && $item !== '') {
                            $assets[] = 'public/build/'.ltrim($item, '/');
                        }
                    }
                }
            }
        }

        return array_values(array_unique($assets));
    }

    /**
     * Memastikan biner PHP CLI yang dipakai linting bukan php-win.exe.
     */
    private function resolveCliPhpBinary(): string
    {
        if (strtolower(basename(PHP_BINARY)) === 'php-win.exe') {
            $cliBinary = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'php.exe';
            if (File::exists($cliBinary)) {
                return $cliBinary;
            }
        }

        return PHP_BINARY;
    }

    /**
     * Menyusun pesan commit ringkas dan deskriptif.
     *
     * @param  array<int, string>  $candidates
     */
    private function buildCommitMessage(array $candidates): string
    {
        $sample = array_map(fn (string $p): string => basename($p), array_slice($candidates, 0, 3));
        $suffix = count($candidates) > 3 ? ' (+'.(count($candidates) - 3).' lainnya)' : '';
        $timestamp = now('Asia/Jakarta')->format('Y-m-d H:i');

        return 'chore(auto-sync): update '.count($candidates).' file ['.implode(', ', $sample)."{$suffix}] ({$timestamp} WIB)";
    }

    /**
     * Memeriksa apakah git sedang berada di tengah merge, rebase, atau cherry-pick.
     */
    private function isGitOperationInProgress(string $repoPath): bool
    {
        $markers = [
            $repoPath.'/.git/MERGE_HEAD',
            $repoPath.'/.git/CHERRY_PICK_HEAD',
            $repoPath.'/.git/rebase-merge',
            $repoPath.'/.git/rebase-apply',
        ];

        foreach ($markers as $marker) {
            if (File::exists($marker)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Menjalankan perintah git di dalam direktori proyek dengan TLS backend yang aman.
     *
     * @param  array<int, string>  $args
     * @param  array<string, string>  $env
     * @return array{ok: bool, exit_code: int, output: string, raw_output: string, error: string}
     */
    private function runGit(string $repoPath, array $args, array $env = []): array
    {
        $command = array_merge(['git', '-c', 'http.sslBackend=openssl'], $args);
        $process = new Process($command, $repoPath, $env === [] ? null : $env, null, 180);
        $process->run();

        $rawOutput = $process->getOutput();

        return [
            'ok' => $process->isSuccessful(),
            'exit_code' => $process->getExitCode() ?? 1,
            'output' => trim($rawOutput),
            'raw_output' => $rawOutput,
            'error' => trim($process->getErrorOutput() ?: $rawOutput),
        ];
    }

    /**
     * Menentukan path root repository.
     */
    private function resolveRepoPath(): string
    {
        return base_path();
    }

    /**
     * Mencatat riwayat sinkronisasi ke storage/logs/git-autosync.log.
     */
    private function appendSyncLog(string $repoPath, string $line): void
    {
        $logDir = $repoPath.'/storage/logs';
        File::ensureDirectoryExists($logDir);
        $logFile = $logDir.'/git-autosync.log';

        if (File::exists($logFile) && File::size($logFile) > 2 * 1024 * 1024) {
            File::move($logFile, $logFile.'.prev');
        }

        $timestamp = now('Asia/Jakarta')->format('Y-m-d H:i:s');
        File::append($logFile, "[{$timestamp} WIB] {$line}\n");
    }
}
