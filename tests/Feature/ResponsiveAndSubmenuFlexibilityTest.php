<?php

use App\Models\AcademicYear;
use App\Models\KurnasSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->user = User::factory()->create([
        'role' => 'admin',
        'roles' => ['admin', 'super_admin'],
    ]);

    $this->academicYear = AcademicYear::firstOrCreate(
        ['name' => '2025/2026'],
        ['semester' => '1', 'is_active' => true]
    );

    KurnasSetting::firstOrCreate(
        ['is_active' => true],
        [
            'academic_year_id' => $this->academicYear->id,
            'semester' => '1',
            'is_locked' => false,
            'report_date' => Carbon::now()->addWeeks(2)->toDateString(),
            'report_place' => 'Lengkong',
            'headmaster_name' => 'H. Jajang Sutisna, M.Pd.',
            'headmaster_nip' => '196805141994121001',
        ]
    );
});

test('global responsive design defines consistent mobile-first, tablet, desktop, widescreen, tv, kiosk, and orientation css rules', function () {
    $cssPath = resource_path('css/app.css');
    expect(File::exists($cssPath))->toBeTrue();

    $css = File::get($cssPath);

    // Consistent breakpoints from small mobile through 4K/Kiosk/Smart TV
    expect($css)->toContain('--breakpoint-xs:')
        ->and($css)->toContain('--breakpoint-sm:')
        ->and($css)->toContain('--breakpoint-md:')
        ->and($css)->toContain('--breakpoint-lg:')
        ->and($css)->toContain('--breakpoint-xl:')
        ->and($css)->toContain('--breakpoint-2xl:')
        ->and($css)->toContain('--breakpoint-3xl:')
        ->and($css)->toContain('--breakpoint-4xl:')
        // Orientation & short-landscape viewport rules
        ->and($css)->toContain('@media (orientation: landscape) and (max-height: 540px)')
        ->and($css)->toContain('@media (min-width: 640px) and (max-width: 1023px) and (orientation: portrait)')
        // Universal popover/submenu form & bottom-sheet containment
        ->and($css)->toContain('[data-responsive-popover]')
        ->and($css)->toContain('max-width: calc(100vw - 1rem)')
        ->and($css)->toContain('max-height: calc(100dvh - 1rem)')
        ->and($css)->toContain('overflow-x: clip;');

    // Compiled Vite manifest & CSS contains production styles
    $manifestPath = public_path('build/manifest.json');
    expect(File::exists($manifestPath))->toBeTrue();
    $manifest = json_decode(File::get($manifestPath), true);
    expect($manifest)->toHaveKey('resources/css/app.css');

    $compiledCssPath = public_path('build/'.$manifest['resources/css/app.css']['file']);
    expect(File::exists($compiledCssPath))->toBeTrue();
    $compiledCss = File::get($compiledCssPath);

    expect($compiledCss)->toContain('data-responsive-popover')
        ->and($compiledCss)->toContain('calc(100dvh - 1rem)')
        ->and($compiledCss)->toContain('calc(100vw - 1rem)');
});

test('master app layout prevents header popover clipping and includes viewport clamping engine', function () {
    $response = $this->actingAs($this->user)->get(route('rapor_kurnas.index'));

    $response->assertStatus(200);
    $html = $response->getContent();

    expect($html)->toContain('overflow-x-clip')
        ->and($html)->toContain('app-header min-h-14 sm:min-h-16')
        ->and($html)->toContain('id="notification-dropdown"')
        ->and($html)->toContain('data-responsive-popover')
        ->and($html)->toContain('w-[min(22rem,calc(100vw-1rem))]')
        ->and($html)->toContain('w-[min(19rem,88vw)] sm:w-80')
        ->and($html)->toContain('window.clampPopoverToViewport');
});

test('clicked submenu popovers and inline upload forms use viewport-safe responsive classes', function () {
    $sisHtml = File::get(resource_path('views/sis/index.blade.php'));
    $cbtHtml = File::get(resource_path('views/cbt/index.blade.php'));
    $bibhpHtml = File::get(resource_path('views/sarpras/bibhp/index.blade.php'));
    $bibiHtml = File::get(resource_path('views/sarpras/bibi/index.blade.php'));
    $attendanceHtml = File::get(resource_path('views/attendance/index.blade.php'));
    $worshipHtml = File::get(resource_path('views/worship/index.blade.php'));
    $lmsCourseHtml = File::get(resource_path('views/lms/course.blade.php'));
    $curhatHtml = File::get(resource_path('views/bk/curhat/index.blade.php'));
    $importModalHtml = File::get(resource_path('views/components/import-modal.blade.php'));

    expect($sisHtml)->toContain('popover-form-sheet')
        ->and($sisHtml)->toContain('w-full sm:w-80 sm:absolute sm:right-0')
        ->and($cbtHtml)->toContain('w-[min(16rem,calc(100vw-2rem))] sm:w-64')
        ->and($bibhpHtml)->toContain('w-[min(18rem,calc(100vw-1.5rem))] sm:w-72')
        ->and($bibiHtml)->toContain('w-[min(18rem,calc(100vw-1.5rem))] sm:w-72')
        ->and($attendanceHtml)->toContain('w-[min(12rem,calc(100vw-2rem))] sm:w-44')
        ->and($worshipHtml)->toContain('w-[min(12rem,calc(100vw-2rem))] sm:w-44')
        ->and($lmsCourseHtml)->toContain('w-[min(13rem,calc(100vw-2rem))] sm:w-48')
        ->and($curhatHtml)->toContain('w-[min(14rem,calc(100vw-2rem))] sm:w-56')
        ->and($importModalHtml)->toContain('flex items-end sm:items-center')
        ->and($importModalHtml)->toContain('max-h-[92dvh] my-auto flex flex-col overflow-hidden');
});

test('all rapor kurnas pages and reference tabs render cleanly with mobile-first modals and grids', function () {
    $routesToCheck = [
        route('rapor_kurnas.index'),
        route('rapor_kurnas.learning_goals'),
        route('rapor_kurnas.scores'),
        route('rapor_kurnas.cocurricular'),
        route('rapor_kurnas.homeroom'),
        route('rapor_kurnas.monitoring'),
        route('rapor_kurnas.growth'),
        route('rapor_kurnas.settings'),
        route('rapor_kurnas.diploma'),
        route('rapor_kurnas.print_hub'),
        route('rapor_kurnas.users'),
        route('rapor_kurnas.backup_restore'),
        route('rapor_kurnas.references', ['tab' => 'sekolah']),
        route('rapor_kurnas.references', ['tab' => 'guru']),
        route('rapor_kurnas.references', ['tab' => 'siswa']),
        route('rapor_kurnas.references', ['tab' => 'kelas']),
        route('rapor_kurnas.references', ['tab' => 'mapel']),
        route('rapor_kurnas.references', ['tab' => 'pembelajaran']),
        route('rapor_kurnas.references', ['tab' => 'ekskul']),
        route('rapor_kurnas.references', ['tab' => 'tanggal_rapor']),
    ];

    foreach ($routesToCheck as $url) {
        $this->actingAs($this->user)
            ->get($url)
            ->assertStatus(200);
    }

    $refsView = File::get(resource_path('views/rapor_kurnas/references/index.blade.php'));
    $tpView = File::get(resource_path('views/rapor_kurnas/learning_goals/index.blade.php'));
    $settingsView = File::get(resource_path('views/rapor_kurnas/settings/index.blade.php'));
    $dashboardView = File::get(resource_path('views/rapor_kurnas/dashboard.blade.php'));

    expect($refsView)->toContain('items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto')
        ->and($refsView)->toContain('max-h-[92dvh] my-auto')
        ->and($tpView)->toContain('grid-cols-1 sm:grid-cols-3 gap-3')
        ->and($settingsView)->toContain('grid-cols-1 sm:grid-cols-2 gap-2.5')
        ->and($settingsView)->toContain('grid-cols-2 sm:grid-cols-4 gap-2')
        ->and($dashboardView)->toContain('grid-cols-1 xs:grid-cols-2 lg:grid-cols-4');
});
