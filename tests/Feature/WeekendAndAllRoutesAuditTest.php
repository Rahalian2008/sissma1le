<?php

use App\Models\Asset;
use App\Models\AssetMaintenance;
use App\Models\CashTransaction;
use App\Models\Good;
use App\Models\GoodsBorrowing;
use App\Models\LetterExpedition;
use App\Models\ParentGuardian;
use App\Models\SchoolClass;
use App\Models\SchoolHoliday;
use App\Models\StockOpname;
use App\Models\Student;
use App\Models\StudentScholarship;
use App\Models\Subject;
use App\Models\TaxRecord;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;

afterEach(function (): void {
    Carbon::setTestNow();
});

test('AttendanceService getScheduleForDay works cleanly across all 7 days, inactive days, and holidays without undefined variable', function () {
    $days = [
        '2026-11-30', // Senin
        '2026-12-01', // Selasa
        '2026-12-02', // Rabu
        '2026-12-03', // Kamis
        '2026-12-04', // Jumat
        '2026-12-05', // Sabtu (default inactive)
        '2026-12-06', // Minggu
    ];

    foreach ($days as $dateStr) {
        $schedule = AttendanceService::getScheduleForDay(Carbon::parse($dateStr, 'Asia/Jakarta'));
        expect($schedule)->toBeArray()
            ->and($schedule)->toHaveKeys(['day', 'day_name', 'is_active', 'is_holiday', 'holiday_name', 'in_start', 'in_on_time', 'in_late_cutoff', 'out_start', 'out_end'])
            ->and($schedule['day_name'])->not->toBeEmpty();
    }

    $saturday = AttendanceService::getScheduleForDay(Carbon::parse('2026-12-05', 'Asia/Jakarta'));
    expect($saturday['day'])->toBe('sabtu')
        ->and($saturday['day_name'])->toBe('Sabtu')
        ->and($saturday['is_active'])->toBeFalse()
        ->and($saturday['holiday_name'])->toBe('Hari Libur (Sabtu)');

    SchoolHoliday::create([
        'name' => 'Libur Khusus Pengujian',
        'start_date' => '2026-12-07',
        'end_date' => '2026-12-07',
        'type' => 'nasional',
    ]);
    $holidaySchedule = AttendanceService::getScheduleForDay(Carbon::parse('2026-12-07', 'Asia/Jakarta'));
    expect($holidaySchedule['is_holiday'])->toBeTrue()
        ->and($holidaySchedule['is_active'])->toBeFalse()
        ->and($holidaySchedule['holiday_name'])->toBe('Libur Khusus Pengujian');
});

test('all user roles and double roles render dashboard cleanly without 500 error on Saturday, Sunday, and Holiday', function () {
    $class = SchoolClass::first() ?? SchoolClass::create(['name' => 'XI IPA Audit', 'grade' => 'XI', 'academic_year' => '2026/2027']);

    $rolesToTest = [
        'super_admin',
        'admin',
        'kepala_sekolah',
        'pengawas_pembina',
        'wakasek_kurikulum',
        'kurikulum',
        'wakasek_kesiswaan',
        'kesiswaan',
        'wakasek_humas',
        'humas',
        'wakasek_sarpras',
        'sarpras',
        'kepala_laboratorium',
        'guru',
        'wali_kelas',
        'bk',
        'koordinator_bk',
        'guru_bk',
        'pembina_ekstra',
        'guru_piket',
        'tu',
        'staff',
        'kepala_administrasi',
        'bendahara_bosp',
        'ta_kesiswaan',
        'ta_kepegawaian',
        'ta_persuratan',
        'ta_sarpras',
        'tu_piket',
        'operator',
        'operator_dapodik',
        'koordinator_keagamaan',
        'kepala_perpustakaan',
        'satpam',
        'siswa',
        'orang_tua',
    ];

    $datesToTest = [
        'sabtu' => '2026-12-05 15:15:00',
        'minggu' => '2026-12-06 09:00:00',
        'senin' => '2026-12-07 08:30:00',
    ];

    $studentUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa']]);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'nis' => fake()->unique()->numerify('2690####'),
        'nisn' => fake()->unique()->numerify('009990####'),
        'name' => 'Siswa Audit Weekend',
        'gender' => 'L',
        'class_id' => $class->id,
        'is_active' => true,
    ]);

    $parentUser = User::factory()->create(['role' => 'orang_tua', 'roles' => ['orang_tua']]);
    ParentGuardian::create([
        'user_id' => $parentUser->id,
        'student_id' => $student->id,
        'name' => 'Orang Tua Audit',
        'relationship' => 'Ayah',
        'phone' => '081200001111',
    ]);

    $multiUser = User::factory()->create([
        'role' => 'guru',
        'roles' => ['guru', 'wali_kelas', 'wakasek_kurikulum', 'wakasek_kesiswaan', 'wakasek_humas', 'wakasek_sarpras', 'bendahara_bosp', 'kepala_perpustakaan'],
    ]);
    $multiTeacher = Teacher::create([
        'user_id' => $multiUser->id,
        'name' => 'Guru Multi Audit',
        'nip' => fake()->unique()->numerify('19770101##########'),
        'is_active' => true,
    ]);
    $class->update(['homeroom_teacher_id' => $multiTeacher->id]);

    foreach ($datesToTest as $dayLabel => $ts) {
        Carbon::setTestNow(Carbon::parse($ts, 'Asia/Jakarta'));

        foreach ($rolesToTest as $r) {
            if ($r === 'siswa') {
                $u = $studentUser;
            } elseif ($r === 'orang_tua') {
                $u = $parentUser;
            } else {
                $u = User::factory()->create(['role' => $r, 'roles' => [$r]]);
                if (in_array($r, ['guru', 'wali_kelas', 'wakasek_kurikulum', 'kurikulum', 'pembina_ekstra', 'guru_piket', 'bk', 'koordinator_bk', 'guru_bk'], true)) {
                    Teacher::create([
                        'user_id' => $u->id,
                        'name' => 'Guru '.$r,
                        'nip' => fake()->unique()->numerify('1981########'),
                        'is_active' => true,
                    ]);
                }
            }

            $resp = $this->actingAs($u)->withSession(['active_role' => $r])->get(route('dashboard'));
            expect($resp->status())->toBeLessThan(500, "500 error on /dashboard for role [$r] on [$dayLabel]: ".($resp->exception ? $resp->exception->getMessage().' @ '.$resp->exception->getFile().':'.$resp->exception->getLine() : ''));
        }

        // Combined all_roles mode on weekend & weekday
        $multiResp = $this->actingAs($multiUser)->withSession(['active_role' => 'all_roles'])->get(route('dashboard'));
        expect($multiResp->status())->toBeLessThan(500, "500 error on /dashboard all_roles on [$dayLabel]: ".($multiResp->exception ? $multiResp->exception->getMessage().' @ '.$multiResp->exception->getFile().':'.$multiResp->exception->getLine() : ''));
    }
});

test('all parameterless GET application routes respond without 500 error on Saturday', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-05 15:15:00', 'Asia/Jakarta')); // Saturday

    $superAdmin = User::factory()->create([
        'role' => 'super_admin',
        'roles' => ['super_admin', 'admin', 'kepala_sekolah', 'pengawas_pembina', 'wakasek_kurikulum', 'wakasek_kesiswaan', 'wakasek_humas', 'wakasek_sarpras', 'guru', 'wali_kelas', 'bk', 'kepala_administrasi', 'bendahara_bosp', 'kepala_perpustakaan', 'koordinator_keagamaan'],
        'is_active' => true,
    ]);
    Teacher::create([
        'user_id' => $superAdmin->id,
        'name' => 'Super Admin Audit',
        'nip' => fake()->unique()->numerify('19750101##########'),
        'is_active' => true,
    ]);

    $skipUris = [
        'up',
        'sanctum/csrf-cookie',
        'artisan-optimize-clear',
        'logout',
        'api/website/live-stats',
        'kiosk/data',
    ];

    $errors = [];
    foreach (Route::getRoutes() as $route) {
        if (! in_array('GET', $route->methods(), true)) {
            continue;
        }
        $uri = ltrim($route->uri(), '/');
        if (str_contains($uri, '{') || str_starts_with($uri, '_') || in_array($uri, $skipUris, true)) {
            continue;
        }

        try {
            $response = $this->actingAs($superAdmin)
                ->withSession(['active_role' => 'super_admin'])
                ->get('/'.$uri);

            $statusCode = $response->getStatusCode();
            if ($statusCode >= 500) {
                $ex = $response->exception;
                $errors[] = sprintf(
                    '/%s [%s] => HTTP %d: %s (%s:%s)',
                    $uri,
                    $route->getName() ?? '-',
                    $statusCode,
                    $ex ? $ex->getMessage() : 'Unknown 500',
                    $ex ? str_replace(base_path().DIRECTORY_SEPARATOR, '', $ex->getFile()) : '',
                    $ex ? $ex->getLine() : ''
                );
            }
        } catch (Throwable $e) {
            $errors[] = sprintf(
                '/%s [%s] => Exception: %s (%s:%s)',
                $uri,
                $route->getName() ?? '-',
                $e->getMessage(),
                str_replace(base_path().DIRECTORY_SEPARATOR, '', $e->getFile()),
                $e->getLine()
            );
        }
    }

    expect($errors)->toBe([], "Found 500/Exception routes:\n".implode("\n", $errors));
});

test('fixed routes, seeded TU tables, and key roles render cleanly without 500 error', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-05 15:15:00', 'Asia/Jakarta'));

    $superAdmin = User::factory()->create([
        'role' => 'super_admin',
        'roles' => ['super_admin', 'admin', 'kepala_sekolah', 'pengawas_pembina', 'wakasek_kurikulum', 'guru', 'wali_kelas', 'kepala_administrasi', 'bendahara_bosp', 'ta_sarpras', 'ta_persuratan', 'ta_kepegawaian', 'ta_kesiswaan'],
        'is_active' => true,
    ]);
    Teacher::create([
        'user_id' => $superAdmin->id,
        'name' => 'Admin Audit Route',
        'nip' => fake()->unique()->numerify('19760101##########'),
        'is_active' => true,
    ]);

    $class = SchoolClass::create(['name' => 'XII IPA Audit', 'grade' => 'XII', 'academic_year' => '2026/2027']);
    $studentUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa']]);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'nis' => fake()->unique()->numerify('2691####'),
        'nisn' => fake()->unique()->numerify('009991####'),
        'name' => 'Siswa Audit Seed',
        'gender' => 'P',
        'class_id' => $class->id,
        'is_active' => true,
    ]);
    $parentUser = User::factory()->create(['role' => 'orang_tua', 'roles' => ['orang_tua']]);
    ParentGuardian::create([
        'user_id' => $parentUser->id,
        'student_id' => $student->id,
        'name' => 'Wali Siswa Audit',
        'relationship' => 'Ibu',
        'phone' => '081200002222',
    ]);

    Subject::create(['name' => 'Informatika Audit', 'code' => 'INF-AUD', 'kkm' => 75]);

    $good = Good::create(['name' => 'Kertas A4 Audit', 'unit' => 'Rim', 'current_stock' => 10, 'minimum_stock' => 2]);
    StockOpname::create([
        'opname_date' => '2026-12-05',
        'inspector_name' => 'Petugas Gudang Audit',
        'good_id' => $good->id,
        'system_stock' => 10,
        'physical_stock' => 9,
        'difference' => -1,
        'explanation' => 'Selisih penghitungan',
        'official_report_number' => 'BA-OPNAME/202612/001',
    ]);
    $borrowing = GoodsBorrowing::create([
        'borrowing_number' => 'PINJAM/2026/0001',
        'borrower_name' => 'Guru Audit',
        'borrower_type' => 'Guru',
        'good_or_asset_name' => 'Proyektor',
        'quantity' => 1,
        'borrow_date' => '2026-12-05',
        'expected_return_date' => '2026-12-06',
        'status' => 'Dipinjam',
    ]);
    LetterExpedition::create([
        'expedition_number' => 'EXP/2026/0001',
        'letter_number' => '421/001/2026',
        'letter_date' => '2026-12-05',
        'delivery_date' => '2026-12-05',
        'recipient_name' => 'KCD Wilayah V',
        'destination_type' => 'Eksternal',
        'subject' => 'Surat Pengantar',
        'receipt_status' => 'Terkirim',
    ]);
    $cashTx = CashTransaction::create([
        'transaction_date' => '2026-12-05',
        'type' => 'Pengeluaran',
        'description' => 'Pembelian ATK Audit',
        'credit' => 1000000,
    ]);
    TaxRecord::create([
        'cash_transaction_id' => $cashTx->id,
        'tax_type' => 'PPN',
        'tax_base' => 1000000,
        'rate_percentage' => 11,
        'tax_amount' => 110000,
        'status' => 'Dipotong',
    ]);
    $asset = Asset::create(['name' => 'Laptop Audit', 'procurement_year' => 2026]);
    AssetMaintenance::create([
        'asset_id' => $asset->id,
        'request_date' => '2026-12-05',
        'issue_description' => 'Perawatan rutin',
        'estimated_cost' => 150000,
        'status' => 'Diajukan',
    ]);
    StudentScholarship::create([
        'student_id' => $student->id,
        'scholarship_name' => 'PIP',
        'source' => 'Kemendikbud',
        'amount' => 1000000,
        'period' => '2026',
        'status' => 'Diajukan',
    ]);

    $targetedUrls = [
        '/ai',
        '/attendance/early-leave/recap',
        '/attendance/early-leave/recap/print',
        '/attendance/school-pass/recap',
        '/attendance/school-pass/recap/print',
        '/reports/export-csv',
        '/lms/supervision',
        '/lms/documents/export/curriculum-matrix',
        '/lms/documents/prota/print',
        '/lms/documents/promes/print',
        '/lms/documents/atp/print',
        '/letters/expeditions',
        '/letters/expeditions/print',
        '/warehouse/borrowings',
        "/warehouse/borrowings/{$borrowing->id}/print",
        '/warehouse/stock-opnames',
        '/warehouse/stock-opnames/print',
        '/employees/leaves',
        '/employees/print',
        '/employees/export-csv',
        '/master-references/create',
        '/finance/taxes',
        '/sarpras/maintenance',
        '/scholarships',
        '/students/scholarships',
    ];

    foreach ($targetedUrls as $url) {
        $resp = $this->actingAs($superAdmin)->withSession(['active_role' => 'super_admin'])->get($url);
        $ex = property_exists($resp, 'exception') ? $resp->exception : null;
        expect($resp->getStatusCode())->toBeLessThan(500, "Failed URL [{$url}]: ".($ex ? $ex->getMessage() : 'HTTP '.$resp->getStatusCode()));
    }

    expect(route('cbt.student.save_answer', 1))->toContain('/cbt/exams/1/save-answer')
        ->and(route('cbt.student.report_violation', 1))->toContain('/cbt/exams/1/report-violation');

    $skipUris = ['up', 'sanctum/csrf-cookie', 'artisan-optimize-clear', 'logout', 'api/website/live-stats', 'kiosk/data'];
    $nonAdminRoles = ['guru', 'kepala_sekolah', 'pengawas_pembina', 'tu', 'siswa', 'orang_tua'];

    $roleErrors = [];
    foreach ($nonAdminRoles as $roleName) {
        if ($roleName === 'siswa') {
            $actor = $studentUser;
        } elseif ($roleName === 'orang_tua') {
            $actor = $parentUser;
        } else {
            $actor = User::factory()->create(['role' => $roleName, 'roles' => [$roleName]]);
            if ($roleName === 'guru') {
                Teacher::create([
                    'user_id' => $actor->id,
                    'name' => 'Guru Audit Crawl',
                    'nip' => fake()->unique()->numerify('1982########'),
                    'is_active' => true,
                ]);
            }
        }

        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }
            $uri = ltrim($route->uri(), '/');
            if (str_contains($uri, '{') || str_starts_with($uri, '_') || in_array($uri, $skipUris, true)) {
                continue;
            }

            $resp = $this->actingAs($actor)->withSession(['active_role' => $roleName])->get('/'.$uri);
            if ($resp->getStatusCode() >= 500) {
                $ex = property_exists($resp, 'exception') ? $resp->exception : null;
                $roleErrors[] = sprintf(
                    '[%s] /%s => HTTP %d: %s (%s:%s)',
                    $roleName,
                    $uri,
                    $resp->getStatusCode(),
                    $ex ? $ex->getMessage() : 'Unknown 500',
                    $ex ? str_replace(base_path().DIRECTORY_SEPARATOR, '', $ex->getFile()) : '',
                    $ex ? $ex->getLine() : ''
                );
            }
        }
    }

    expect($roleErrors)->toBe([], "Found role 500 errors:\n".implode("\n", $roleErrors));
});
