<?php

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\User;
use App\Services\AiStudentAnalysisService;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    SchoolSetting::set('school_name', 'SMA Negeri 1 Lengkong');
    SchoolSetting::set('gemini_api_key', '');
    config(['services.gemini.api_key' => '']);
});

test('class attendance recap calculates accurately without individual student names and print view returns 200', function () {
    $academicYear = AcademicYear::first() ?? AcademicYear::create([
        'name' => '2026/2027',
        'semester' => 'GANJIL',
        'is_active' => true,
        'start_date' => '2026-07-01',
        'end_date' => '2026-12-31',
    ]);

    $classA = SchoolClass::create([
        'name' => 'X-RECAP-A',
        'grade' => '10',
        'academic_year_id' => $academicYear->id,
    ]);

    $classB = SchoolClass::create([
        'name' => 'X-RECAP-B',
        'grade' => '10',
        'academic_year_id' => $academicYear->id,
    ]);

    $studentA1 = Student::create([
        'name' => 'Siswa A1 Rahasia',
        'nis' => '881101',
        'nisn' => '00881101',
        'gender' => 'L',
        'class_id' => $classA->id,
        'academic_year_id' => $academicYear->id,
        'is_active' => true,
    ]);

    $studentA2 = Student::create([
        'name' => 'Siswa A2 Rahasia',
        'nis' => '881102',
        'nisn' => '00881102',
        'gender' => 'P',
        'class_id' => $classA->id,
        'academic_year_id' => $academicYear->id,
        'is_active' => true,
    ]);

    $studentB1 = Student::create([
        'name' => 'Siswa B1 Rahasia',
        'nis' => '882201',
        'nisn' => '00882201',
        'gender' => 'L',
        'class_id' => $classB->id,
        'academic_year_id' => $academicYear->id,
        'is_active' => true,
    ]);

    $today = Carbon::today('Asia/Jakarta')->toDateString();

    // Create attendance records
    Attendance::create([
        'student_id' => $studentA1->id,
        'student_name' => $studentA1->name,
        'nis' => $studentA1->nis,
        'nisn' => $studentA1->nisn,
        'class_id' => $classA->id,
        'date' => $today,
        'time' => '06:55:00',
        'status' => 'HADIR',
        'method' => 'RFID',
    ]);

    Attendance::create([
        'student_id' => $studentA2->id,
        'student_name' => $studentA2->name,
        'nis' => $studentA2->nis,
        'nisn' => $studentA2->nisn,
        'class_id' => $classA->id,
        'date' => $today,
        'time' => '07:15:00',
        'status' => 'TERLAMBAT',
        'method' => 'SELFIE',
    ]);

    Attendance::create([
        'student_id' => $studentB1->id,
        'student_name' => $studentB1->name,
        'nis' => $studentB1->nis,
        'nisn' => $studentB1->nisn,
        'class_id' => $classB->id,
        'date' => $today,
        'status' => 'IZIN',
        'method' => 'MANUAL',
    ]);

    $service = app(ReportService::class);
    $recap = $service->getClassAttendanceRecap($today, $today);

    expect($recap['class_recaps'])->not->toBeEmpty();

    $recapA = $recap['class_recaps']->firstWhere('class_id', $classA->id);
    expect($recapA)->not->toBeNull();
    expect($recapA['student_count'])->toBe(2);
    expect($recapA['hadir'])->toBe(1);
    expect($recapA['terlambat'])->toBe(1);
    expect($recapA['percentage'])->toBe(100.0);

    $recapB = $recap['class_recaps']->firstWhere('class_id', $classB->id);
    expect($recapB)->not->toBeNull();
    expect($recapB['student_count'])->toBe(1);
    expect($recapB['izin'])->toBe(1);

    // Test print view
    $admin = User::first() ?? User::create([
        'name' => 'Admin Testing',
        'email' => 'admin_test@sma1le.sch.id',
        'password' => bcrypt('password'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $response = $this->actingAs($admin)->get(route('reports.print.class_recap', [
        'start_date' => $today,
        'end_date' => $today,
    ]));

    $response->assertOk();
    $response->assertSee('REKAPITULASI KEHADIRAN SISWA SEMUA ROMBONGAN BELAJAR');
    $response->assertSee('X-RECAP-A');
    $response->assertSee('X-RECAP-B');
    // Verify it doesn't display individual student names
    $response->assertDontSee('Siswa A1 Rahasia');
    $response->assertDontSee('Siswa B1 Rahasia');
    $response->assertSee('JUMLAH TOTAL KESELURUHAN');
});

test('digital raport routes and artisan command are completely removed', function () {
    expect(Route::has('raport.index'))->toBeFalse();
    expect(Route::has('raport.show'))->toBeFalse();
    expect(Route::has('raport.print'))->toBeFalse();
    expect(Route::has('raport.generate_ai'))->toBeFalse();
    expect(Route::has('raport.generate_single'))->toBeFalse();
    expect(array_key_exists('raport:generate-ai', Artisan::all()))->toBeFalse();
});

test('ai student analysis assigns 0% and warning sentiment when 7 kebiasaan is not filled', function () {
    $academicYear = AcademicYear::first() ?? AcademicYear::create([
        'name' => '2026/2027',
        'semester' => 'GANJIL',
        'is_active' => true,
        'start_date' => '2026-07-01',
        'end_date' => '2026-12-31',
    ]);

    $class = SchoolClass::create([
        'name' => 'X-NOHABIT-1',
        'grade' => '10',
        'academic_year_id' => $academicYear->id,
    ]);

    $student = Student::create([
        'name' => 'Siswa Belum Isi Habit',
        'nis' => '991101',
        'nisn' => '00991101',
        'gender' => 'L',
        'class_id' => $class->id,
        'academic_year_id' => $academicYear->id,
        'is_active' => true,
    ]);

    $analysisService = app(AiStudentAnalysisService::class);
    $analysis = $analysisService->analyzeStudent($student, '2026-09-01', '2026-09-23');

    expect($analysis['metrics']['habit_score'])->toBe(0.0);
    expect($analysis['metrics']['habit_status'])->toBe('BELUM_TERPANTAU');

    $habitConclusion = collect($analysis['kesimpulan'])->firstWhere('dimension', 'Karakter 7 Kebiasaan');
    expect($habitConclusion)->not->toBeNull();
    expect($habitConclusion['sentiment'])->toBe('warning');
    expect($habitConclusion['insight'])->toContain('belum memiliki catatan pengisian jurnal');
});
