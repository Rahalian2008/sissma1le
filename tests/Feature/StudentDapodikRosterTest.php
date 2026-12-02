<?php

use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\StudentMasterService;

test('authoritative dapodik student dataset contains exactly 798 students with valid rombels', function () {
    $students = StudentMasterService::loadAuthoritativeStudents();

    expect(count($students))->toBe(798);

    $rombels = array_unique(array_map(fn ($s) => trim($s['rombel'] ?? ''), $students));
    expect(count($rombels))->toBe(22);

    $sample = $students[0];
    expect($sample)->toHaveKeys(['name', 'nisn', 'nik', 'gender', 'rombel']);
});

test('StudentMasterService purgeUnlistedOrphanStudents correctly purges students outside 798 dapodik list', function () {
    // Buat siswa dummy yang tidak ada di daftar Dapodik
    $orphan = Student::create([
        'nis' => '99999999',
        'name' => 'SISWA DUMMY TIDAK TERDAFTAR',
        'nisn' => '9999999999',
        'nik' => '9999999999999999',
        'status' => 'aktif',
        'is_active' => true,
    ]);

    expect(Student::where('id', $orphan->id)->exists())->toBeTrue();

    // Jalankan pembersihan
    $purged = StudentMasterService::purgeUnlistedOrphanStudents();
    $purgedIds = array_column($purged, 'id');

    expect(in_array($orphan->id, $purgedIds))->toBeTrue();
    expect(Student::where('id', $orphan->id)->exists())->toBeFalse();
});

test('StudentMasterService correctly updates student class_id and current_rombel matching dapodik data', function () {
    $firstRecord = StudentMasterService::loadAuthoritativeStudents()[0];
    $targetRombel = $firstRecord['rombel'];

    $class = SchoolClass::firstOrCreate(
        ['name' => $targetRombel],
        ['grade' => 'X', 'major' => 'Umum']
    );

    $student = Student::create([
        'nis' => '242510001',
        'name' => $firstRecord['name'],
        'nisn' => $firstRecord['nisn'],
        'nik' => $firstRecord['nik'],
        'class_id' => null,
        'current_rombel' => null,
        'status' => 'aktif',
        'is_active' => true,
    ]);

    $result = StudentMasterService::syncDapodikStudents();

    $student->refresh();
    expect($student->class_id)->toBe($class->id);
    expect($student->current_rombel)->toBe($targetRombel);
    expect($student->status)->toBe('aktif');
    expect($student->is_active)->toBeTrue();
});

test('StudentMasterService bootstrapClassesAndStudentsIfEmpty restores all 22 official classes and 798 students idempotently', function () {
    Student::query()->delete();
    SchoolClass::query()->delete();

    $firstRun = StudentMasterService::bootstrapClassesAndStudentsIfEmpty();

    expect($firstRun['total_classes'])->toBe(22)
        ->and($firstRun['total_students'])->toBe(798)
        ->and(Student::whereNotNull('class_id')->where('is_active', true)->count())->toBe(798);

    // Second run must stay idempotent without creating duplicate classes or students
    $secondRun = StudentMasterService::bootstrapClassesAndStudentsIfEmpty();

    expect($secondRun['created_classes'])->toBe(0)
        ->and($secondRun['created_students'])->toBe(0)
        ->and(SchoolClass::count())->toBe(22)
        ->and(Student::count())->toBe(798);
});
