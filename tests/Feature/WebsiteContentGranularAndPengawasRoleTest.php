<?php

use App\Models\Election;
use App\Models\LibraryVisitor;
use App\Models\QuranTadarusLog;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\ElectionService;
use Database\Seeders\RolePermissionSeeder;

test('guru and tu roles see kelola konten web menu and can create news only', function () {
    $newsOnlyRoles = [
        'guru', 'wali_kelas', 'guru_piket',
        'tu', 'staff', 'tenaga_administrasi', 'kepala_administrasi',
        'bendahara_bosp', 'operator_dapodik', 'ta_kesiswaan',
        'kepala_perpustakaan', 'pustakawan', 'kepala_laboratorium',
    ];

    foreach ($newsOnlyRoles as $roleName) {
        $user = User::factory()->create([
            'role' => $roleName,
            'roles' => [$roleName],
        ]);

        expect($user->canAccessInActiveRole('website_content'))->toBeTrue();
        expect($user->canManageWebsiteContent())->toBeTrue();
        expect($user->allowedWebsiteContentTabs())->toBe(['news']);
    }

    $newsAndAgendaCoordinatorRoles = [
        'bk', 'guru_bk', 'koordinator_bk', 'koordinator_keagamaan', 'pembina_ekstra',
    ];

    foreach ($newsAndAgendaCoordinatorRoles as $roleName) {
        $user = User::factory()->create([
            'role' => $roleName,
            'roles' => [$roleName],
        ]);

        expect($user->canAccessInActiveRole('website_content'))->toBeTrue();
        expect($user->canManageWebsiteContent())->toBeTrue();
        expect($user->allowedWebsiteContentTabs())->toBe(['news', 'agendas']);
    }

    $guruUser = User::factory()->create([
        'name' => 'Ahmad Guru, S.Pd.',
        'role' => 'guru',
        'roles' => ['guru'],
    ]);

    $guruDashboard = $this->actingAs($guruUser)->get(route('dashboard'));
    $guruDashboard->assertStatus(200);
    $guruDashboard->assertSee(route('master.website_content'), false);

    $tuUser = User::factory()->create([
        'name' => 'Siti Aminah, A.Md.',
        'role' => 'tu',
        'roles' => ['tu'],
    ]);

    $response = $this->actingAs($tuUser)->followingRedirects()->get(route('dashboard'));
    $response->assertStatus(200);
    $response->assertSee(route('master.website_content'), false);

    $this->actingAs($tuUser)->get(route('master.website_content'))->assertStatus(200);
    $this->actingAs($tuUser)->get(route('master.website_content', ['tab' => 'agendas']))->assertStatus(403);

    $storeNews = $this->actingAs($tuUser)->post(route('master.website_content.news.store'), [
        'news_title' => 'Pengumuman Pelayanan Administrasi Semester Genap',
        'news_category' => 'Pengumuman',
        'news_date' => '2026-12-03',
        'news_author' => 'Tata Usaha',
        'news_excerpt' => 'Informasi jadwal layanan administrasi siswa dan alumni.',
        'news_content' => 'Pelayanan surat menyurat sekolah buka setiap hari kerja pukul 07.00 hingga 15.00 WIB.',
    ]);
    $storeNews->assertRedirect(route('master.website_content', ['tab' => 'news']));

    $storeAgenda = $this->actingAs($tuUser)->post(route('master.website_content.agenda.store'), [
        'agenda_title' => 'Agenda Tidak Sah',
        'agenda_date' => '2026-12-10',
        'agenda_tag' => 'Umum',
        'agenda_description' => 'Seharusnya ditolak untuk TU.',
    ]);
    $storeAgenda->assertStatus(403);
});

test('all four wakasek roles can manage news and agendas, while kepala sekolah manages all website tabs', function () {
    $wakasekRoles = ['wakasek_kesiswaan', 'wakasek_humas', 'wakasek_sarpras', 'wakasek_kurikulum'];

    foreach ($wakasekRoles as $role) {
        $wakasek = User::factory()->create([
            'role' => $role,
            'roles' => [$role],
        ]);

        expect($wakasek->allowedWebsiteContentTabs())->toBe(['news', 'agendas']);
        $this->actingAs($wakasek)->get(route('master.website_content', ['tab' => 'agendas']))->assertStatus(200);
        $this->actingAs($wakasek)->get(route('master.website_content', ['tab' => 'facilities']))->assertStatus(403);
        $this->actingAs($wakasek)->get(route('master.website_content', ['tab' => 'hero']))->assertStatus(403);

        $agendaResponse = $this->actingAs($wakasek)->post(route('master.website_content.agenda.store'), [
            'agenda_title' => 'Rapat Koordinasi '.strtoupper($role),
            'agenda_date' => '2026-12-12',
            'agenda_tag' => 'Koordinasi',
            'agenda_description' => 'Koordinasi program kerja bidang '.$role,
        ]);
        $agendaResponse->assertRedirect(route('master.website_content', ['tab' => 'agendas']));
    }

    $kepsek = User::factory()->create([
        'role' => 'kepala_sekolah',
        'roles' => ['kepala_sekolah'],
    ]);

    expect($kepsek->allowedWebsiteContentTabs())->toBe([
        'news', 'hero', 'running_text', 'headmaster', 'vision', 'media', 'agendas', 'facilities', 'staff',
    ]);

    foreach ($kepsek->allowedWebsiteContentTabs() as $tab) {
        $this->actingAs($kepsek)->get(route('master.website_content', ['tab' => $tab]))->assertStatus(200);
    }
});

test('pengawas_pembina role exists, is not categorized as guru or tu, and has strictly read-only monitoring access', function () {
    $this->seed(RolePermissionSeeder::class);

    $roleModel = Role::where('name', 'pengawas_pembina')->first();
    expect($roleModel)->not->toBeNull();
    expect($roleModel->display_name)->toBe('Pengawas Pembina');

    $pengawas = User::factory()->create([
        'name' => 'Dr. H. Rahmat Hidayat, M.Pd.',
        'role' => 'pengawas_pembina',
        'roles' => ['pengawas_pembina'],
    ]);

    expect($pengawas->isPengawasPembina())->toBeTrue();
    expect($pengawas->isTeacher())->toBeFalse();
    expect($pengawas->isTu())->toBeFalse();
    expect($pengawas->isTenagaAdministrasi())->toBeFalse();
    expect($pengawas->isKepalaSekolah())->toBeFalse();
    expect($pengawas->isStudent())->toBeFalse();
    expect($pengawas->isParent())->toBeFalse();
    expect($pengawas->canManageWebsiteContent())->toBeFalse();
    expect($pengawas->allowedWebsiteContentTabs())->toBe([]);
    expect($pengawas->canManageTahfidz())->toBeFalse();
    expect($pengawas->canManageLibrary())->toBeFalse();
    expect($pengawas->canAuditAllTadarus())->toBeFalse();
    expect($pengawas->canViewTadarusLeadershipReport())->toBeTrue();
    expect($pengawas->canAccessInActiveRole('dashboard'))->toBeTrue();
    expect($pengawas->canAccessInActiveRole('pengawas_reports'))->toBeTrue();
    expect($pengawas->canAccessInActiveRole('website_content'))->toBeFalse();
    expect($pengawas->canAccessInActiveRole('master_data'))->toBeFalse();
    expect($pengawas->canAccessInActiveRole('tu'))->toBeFalse();

    $electionService = app(ElectionService::class);
    expect($electionService->isUserEligibleAsPtk($pengawas))->toBeFalse();
    expect(QuranTadarusLog::resolveParticipantGroup($pengawas, true))->toBe(QuranTadarusLog::GROUP_PENGAWAS);

    // Create a sample LibraryVisitor using visited_at column to verify Pengawas dashboard query matches MySQL schema
    LibraryVisitor::create([
        'visitor_type' => 'siswa',
        'name' => 'Pengunjung Pustaka Uji',
        'purpose' => LibraryVisitor::PURPOSE_READING,
        'visited_at' => now(),
    ]);

    // Dashboard displays dedicated supervision UI without operational edit links
    $dashResponse = $this->actingAs($pengawas)->get(route('dashboard'));
    $dashResponse->assertStatus(200);
    $dashResponse->assertSee('Mode Supervisi Read-Only');
    $dashResponse->assertSee('Mode Supervisi Eksternal (Read-Only)');
    $dashResponse->assertSee('PermenPANRB 21/2024');
    $dashResponse->assertDontSee(route('master.website_content'), false);
    $dashResponse->assertDontSee(route('master.school_profile'), false);

    // Prepare sample records for report viewing & write-blocking checks
    $studentUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa']]);
    $tadarusLog = QuranTadarusLog::create([
        'user_id' => $studentUser->id,
        'participant_group' => QuranTadarusLog::GROUP_SISWA,
        'surah_number' => 114,
        'surah_name' => 'An-Nas',
        'juz_number' => 30,
        'ayah_start' => 1,
        'ayah_end' => 6,
        'total_ayahs' => 6,
        'reading_mode' => QuranTadarusLog::MODE_DIGITAL,
        'started_at' => now()->subMinutes(5),
        'last_heartbeat_at' => now(),
        'completed_at' => now(),
        'reading_date' => now()->toDateString(),
        'active_seconds' => 60,
        'min_expected_seconds' => 30,
        'scroll_coverage_pct' => 100,
        'checkpoint_passed' => true,
        'validity_score' => 95,
        'verification_status' => QuranTadarusLog::STATUS_VERIFIED,
    ]);

    $election = Election::create([
        'title' => 'Pemilihan Ketua OSIS 2026/2027',
        'category' => Election::CATEGORY_OSIS,
        'status' => Election::STATUS_ACTIVE,
        'voter_scope' => Election::SCOPE_ALL_SCHOOL,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addDay(),
    ]);

    // Read-only report routes return 200
    $this->actingAs($pengawas)->get(route('reports.index'))->assertStatus(200);
    $this->actingAs($pengawas)->get(route('reports.print.combined'))->assertStatus(200);
    $this->actingAs($pengawas)->get(route('reports.print.class_recap'))->assertStatus(200);
    $this->actingAs($pengawas)->get(route('reports.print.attendance'))->assertStatus(200);
    $this->actingAs($pengawas)->get(route('reports.print.discipline'))->assertStatus(200);
    $this->actingAs($pengawas)->get(route('reports.print.habits'))->assertStatus(200);
    $this->actingAs($pengawas)->get(route('discipline.report'))->assertStatus(200);
    $this->actingAs($pengawas)->get(route('tahfidz.report'))->assertStatus(200);
    $this->actingAs($pengawas)->get(route('tahfidz.print'))->assertStatus(200);
    $this->actingAs($pengawas)->get(route('quran.tadarus.ranking'))->assertStatus(200);
    $this->actingAs($pengawas)->get(route('library.reports.index'))->assertStatus(200);
    $this->actingAs($pengawas)->get(route('library.reports.visitors'))->assertStatus(200);
    $this->actingAs($pengawas)->get(route('library.reports.visitors_print'))->assertStatus(200);
    $this->actingAs($pengawas)->get(route('library.reports.loans'))->assertStatus(200);
    $this->actingAs($pengawas)->get(route('elections.index'))->assertStatus(200);
    $this->actingAs($pengawas)->get(route('elections.print_minutes', $election))->assertStatus(200);

    $tadarusReportResponse = $this->actingAs($pengawas)->get(route('quran.tadarus.report'));
    $tadarusReportResponse->assertStatus(200);
    $tadarusReportResponse->assertDontSee('Aksi Audit Pimpinan');
    $this->actingAs($pengawas)->get(route('quran.tadarus.report_print'))->assertStatus(200);

    // Write/mutation actions are strictly forbidden (403)
    $this->actingAs($pengawas)->get(route('master.website_content'))->assertStatus(403);
    $this->actingAs($pengawas)->post(route('master.website_content.news.store'), [
        'news_title' => 'Ditolak',
    ])->assertStatus(403);
    $this->actingAs($pengawas)->get(route('tahfidz.create'))->assertStatus(403);
    $this->actingAs($pengawas)->post(route('tahfidz.store'), [])->assertStatus(403);
    $this->actingAs($pengawas)->patch(route('quran.tadarus.review', $tadarusLog), [
        'decision' => 'approve',
    ])->assertStatus(403);
    $this->actingAs($pengawas)->post(route('library.books.store'), [])->assertStatus(403);
    $this->actingAs($pengawas)->post(route('elections.store'), [])->assertStatus(403);

    $schoolClass = SchoolClass::create([
        'name' => 'X Merdeka 1',
        'grade' => 'X',
    ]);
    $student = Student::create([
        'nis' => '26270001',
        'nisn' => '0099887766',
        'name' => 'Bima Pratama',
        'gender' => 'L',
        'class_id' => $schoolClass->id,
        'is_active' => true,
    ]);
    $this->actingAs($pengawas)->post('/violations', [
        'student_id' => $student->id,
    ])->assertStatus(403);
});

test('super admin can simulate pengawas_pembina role via quick switch', function () {
    $superAdmin = User::factory()->create([
        'role' => 'super_admin',
        'roles' => ['super_admin'],
    ]);

    $switchResponse = $this->actingAs($superAdmin)->post(route('quick.switch'), [
        'role' => 'pengawas_pembina',
    ]);
    $switchResponse->assertRedirect(route('dashboard'));

    $followUp = $this->actingAs($superAdmin)->get(route('dashboard'));
    $followUp->assertStatus(200);
    $followUp->assertSee('Mode Supervisi Read-Only');
});

test('admin can open master users menu and create or update pengawas_pembina account without teacher or tu link', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'roles' => ['admin'],
    ]);

    $indexResponse = $this->actingAs($admin)->get(route('master.users'));
    $indexResponse->assertStatus(200);
    $indexResponse->assertSee('Pengawas Pembina (Supervisi Eksternal / Read-Only)', false);

    $storeResponse = $this->actingAs($admin)->post(route('master.users.store'), [
        'name' => 'Dr. H. Dadang Pengawas, M.Pd.',
        'username' => 'pengawas.lengkong',
        'nip' => '197001011998021001',
        'email' => 'pengawas@disdik.jabarprov.go.id',
        'password' => 'Pengawas123!',
        'role' => 'pengawas_pembina',
        'roles' => ['guru'], // Even if stray form checkbox exists, pengawas_pembina stays strictly isolated
    ]);
    $storeResponse->assertRedirect();

    $created = User::where('username', 'pengawas.lengkong')->firstOrFail();
    expect($created->role)->toBe('pengawas_pembina');
    expect($created->all_roles)->toBe(['pengawas_pembina']);
    expect($created->isPengawasPembina())->toBeTrue();
    expect($created->isTeacher())->toBeFalse();
    expect($created->isTu())->toBeFalse();
    expect($created->teacher)->toBeNull();
    expect($created->employee)->toBeNull();

    // Update user via PUT master.users.update
    $updateResponse = $this->actingAs($admin)->put(route('master.users.update', $created), [
        'name' => 'Dr. H. Dadang Pengawas, M.Pd.',
        'username' => 'pengawas.lengkong',
        'nip' => '197001011998021001',
        'email' => 'pengawas@disdik.jabarprov.go.id',
        'role' => 'pengawas_pembina',
        'is_active' => '1',
    ]);
    $updateResponse->assertRedirect();
    expect($created->fresh()->all_roles)->toBe(['pengawas_pembina']);
});
