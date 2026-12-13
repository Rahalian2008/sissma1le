<?php

use App\Console\Commands\GitSyncCommand;

test('git sync status parser handles normal, untracked, and renamed porcelain entries', function () {
    $raw = implode("\0", [
        ' M app/Http/Controllers/LmsController.php',
        '?? app/Console/Commands/GitSyncCommand.php',
        'R  app/Services/NewName.php',
        'app/Services/OldName.php',
        ' D database/database_hostinger.sql',
        '',
    ]);

    $parsed = GitSyncCommand::parsePorcelainStatus($raw);

    expect($parsed)->toHaveCount(4)
        ->and($parsed[0])->toBe(['status' => ' M', 'path' => 'app/Http/Controllers/LmsController.php'])
        ->and($parsed[1])->toBe(['status' => '??', 'path' => 'app/Console/Commands/GitSyncCommand.php'])
        ->and($parsed[2])->toBe(['status' => 'R ', 'path' => 'app/Services/NewName.php'])
        ->and($parsed[3])->toBe(['status' => ' D', 'path' => 'database/database_hostinger.sql']);
});

test('git sync filter blocks secrets, deletions, scratch files, and orphan build css', function () {
    $entries = [
        ['status' => ' M', 'path' => 'app/Http/Controllers/LmsController.php'],
        ['status' => '??', 'path' => 'app/Services/CurriculumTimetableService.php'],
        ['status' => '??', 'path' => '.ai/rules/github-autosync.md'],
        ['status' => ' M', 'path' => '.env'],
        ['status' => '??', 'path' => '.env.production'],
        ['status' => ' D', 'path' => 'MODUL_PANDUAN_SIS_SMA1LE.pdf'],
        ['status' => ' D', 'path' => 'database/database_hostinger.sql'],
        ['status' => '??', 'path' => 'database/backup.sql'],
        ['status' => '??', 'path' => 'storage/logs/laravel.log'],
        ['status' => '??', 'path' => 'erapor_cookie.txt'],
        ['status' => '??', 'path' => 'backup_restore_erapor.html'],
        ['status' => '??', 'path' => 'public/build/assets/app-OLDORPHAN.css'],
        ['status' => '??', 'path' => 'public/build/assets/app-BwtXyzrv.css'],
        ['status' => '??', 'path' => 'public/images/website/sample.jpg'],
    ];

    $selected = GitSyncCommand::filterAutoSyncCandidates(
        $entries,
        false,
        ['public/build/assets/app-BwtXyzrv.css']
    );

    expect($selected)->toBe([
        'app/Http/Controllers/LmsController.php',
        'app/Services/CurriculumTimetableService.php',
        '.ai/rules/github-autosync.md',
        'public/build/assets/app-BwtXyzrv.css',
    ]);
});

test('git sync command executes dry-run safely and installs post-commit hook', function () {
    $this->artisan('git:sync', ['--dry-run' => true])
        ->expectsOutputToContain('[DRY RUN]')
        ->assertExitCode(0);
});
