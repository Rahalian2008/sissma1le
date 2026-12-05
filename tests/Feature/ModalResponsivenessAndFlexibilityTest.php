<?php

use App\Models\AcademicYear;
use App\Models\CourseClass;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;

afterEach(function (): void {
    Carbon::setTestNow();
});

test('universal modal containment rules and responsive modal utilities are compiled in Vite production build', function () {
    $sourceCss = file_get_contents(resource_path('css/app.css'));
    expect($sourceCss)
        ->toContain('.fixed.inset-0.flex.items-center:not(.items-end):not([class*="lg:static"])')
        ->toContain('max-height: calc(100dvh - 1.5rem);')
        ->toContain('overscroll-behavior: contain;')
        ->toContain('.grid > *');

    $manifestPath = public_path('build/manifest.json');
    expect(file_exists($manifestPath))->toBeTrue();

    $manifest = json_decode((string) file_get_contents($manifestPath), true);
    $builtCssRel = $manifest['resources/css/app.css']['file'] ?? null;
    expect($builtCssRel)->not->toBeNull();

    $builtCssPath = public_path('build/'.$builtCssRel);
    expect(file_exists($builtCssPath))->toBeTrue();

    $builtCss = (string) file_get_contents($builtCssPath);
    expect($builtCss)
        ->toContain('calc(100dvh - 1.5rem)')
        ->toContain('lg:static')
        ->toContain('90dvh')
        ->toContain('col-span-5')
        ->toContain('grid-cols-12');
});

test('LMS subjects, course, journal, planning, and core administrative modals render with flexible viewport-safe classes', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-05 16:55:00', 'Asia/Jakarta'));

    $admin = User::factory()->create([
        'role' => 'super_admin',
        'roles' => ['super_admin', 'admin', 'guru', 'wakasek_kurikulum', 'kepala_perpustakaan', 'ta_persuratan'],
        'is_active' => true,
    ]);
    $teacher = Teacher::create([
        'user_id' => $admin->id,
        'name' => 'Rahmat Hidayat, S.Kom.',
        'nip' => fake()->unique()->numerify('19830324##########'),
        'is_active' => true,
    ]);
    $academicYear = AcademicYear::create([
        'name' => '2026/2027',
        'semester' => 'Ganjil',
        'is_active' => true,
        'start_date' => '2026-07-01',
        'end_date' => '2026-12-31',
    ]);
    $schoolClass = SchoolClass::create([
        'name' => 'XII Merdeka 1',
        'grade' => 'XII',
        'academic_year' => '2026/2027',
        'academic_year_id' => $academicYear->id,
    ]);
    $subject = Subject::create([
        'name' => 'Informatika Tingkat Lanjut',
        'code' => 'INFL-SMA',
        'group' => 'Mata Pelajaran Pilihan',
        'grade' => 'Fase F (Kelas XII)',
        'kkm' => 75,
    ]);
    $courseClass = CourseClass::create([
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'class_id' => $schoolClass->id,
        'academic_year_id' => $academicYear->id,
        'day_of_week' => 'Senin',
        'start_time' => '07:30',
        'end_time' => '09:00',
        'kktp' => 75,
        'is_active' => true,
    ]);

    // 1. /lms/master/subjects (screenshot page)
    $subjectsResp = $this->actingAs($admin)->get(route('lms.master.subjects'));
    $subjectsResp->assertOk()
        ->assertSee('modal-add-course', false)
        ->assertSee('max-w-xl w-full max-h-[90dvh] my-auto flex flex-col overflow-hidden', false)
        ->assertSee('course-schedule-row grid grid-cols-1 sm:grid-cols-12', false);

    // 2. /lms
    $this->actingAs($admin)->get(route('lms.index'))
        ->assertOk()
        ->assertSee('modal-edit-course', false)
        ->assertSee('edit-schedule-row grid grid-cols-1 sm:grid-cols-12', false);

    // 3. /lms/courses/{id}
    $this->actingAs($admin)->get(route('lms.course', $courseClass->id))
        ->assertOk()
        ->assertSee('attendance-schedule-row grid grid-cols-1 sm:grid-cols-12', false)
        ->assertSee('modal-edit-kktp', false);

    // 4. /lms/journals
    $this->actingAs($admin)->get(route('lms.journals.index'))
        ->assertOk()
        ->assertSee('grid grid-cols-2 sm:grid-cols-4', false)
        ->assertSee('grid grid-cols-1 sm:grid-cols-3', false);

    // 5. Other updated administrative & LMS pages
    foreach ([
        route('lms.planning.index'),
        route('attendance.index'),
        route('letters.expeditions.index'),
        route('library.members.index'),
        route('master.categories'),
        route('master.classes'),
        route('master.academic_years'),
        route('habits.journal'),
    ] as $url) {
        $resp = $this->actingAs($admin)->get($url);
        expect($resp->getStatusCode())->toBeLessThan(500, "Failed rendering {$url}");
    }
});

test('no LMS schedule row or modal uses rigid un-responsive grid-cols-12 without sm breakpoint across views', function () {
    $views = [
        resource_path('views/lms/master_subjects.blade.php'),
        resource_path('views/lms/index.blade.php'),
        resource_path('views/lms/course.blade.php'),
    ];

    foreach ($views as $viewPath) {
        $content = (string) file_get_contents($viewPath);
        expect($content)->not->toContain('schedule-row grid grid-cols-12');
    }
});
