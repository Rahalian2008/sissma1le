<?php

use App\Http\Middleware\EnsureMasterRolesSynced;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\User;
use App\Services\UserRoleSyncService;
use App\Support\RolePermissionMatrix;

beforeEach(function () {
    $this->academicYear = AcademicYear::firstOrCreate(
        ['name' => '2026/2027'],
        ['semester' => '1', 'is_active' => true]
    );
    app(UserRoleSyncService::class)->ensureCanonicalRolesExist();
});

test('sidebar removes jurnal mengajar lms menu item across all roles while keeping lms pembelajaran', function (string $role) {
    $user = User::factory()->create([
        'role' => $role,
        'roles' => [$role],
        'is_active' => true,
    ]);
    app(UserRoleSyncService::class)->syncUserRolesFromMasterData($user, [$role], $role, false);

    $html = $this->actingAs($user->fresh())
        ->withSession(['active_role' => $role])
        ->get(route('dashboard'))
        ->assertOk()
        ->getContent();

    $desktopStart = strpos($html, 'id="desktop-sidebar"');
    $desktopEnd = strpos($html, '</aside>', $desktopStart);
    $mobileStart = strpos($html, 'id="mobile-drawer"');
    $mobileEnd = strpos($html, '</aside>', $mobileStart);

    expect($desktopStart)->not->toBeFalse()
        ->and($desktopEnd)->not->toBeFalse()
        ->and($mobileStart)->not->toBeFalse()
        ->and($mobileEnd)->not->toBeFalse();

    $desktopSidebar = substr($html, $desktopStart, $desktopEnd - $desktopStart);
    $mobileDrawer = substr($html, $mobileStart, $mobileEnd - $mobileStart);

    foreach ([$desktopSidebar, $mobileDrawer] as $navHtml) {
        expect($navHtml)->not->toContain('Jurnal Mengajar LMS')
            ->and($navHtml)->not->toContain(route('lms.journals.index'))
            ->and($navHtml)->toContain($role === 'siswa' ? 'Kelas &amp; Tugas (LMS)' : 'LMS Pembelajaran');
    }
})->with([
    'super_admin',
    'admin',
    'kepala_sekolah',
    'wakasek_kurikulum',
    'guru',
    'wali_kelas',
    'siswa',
]);

test('supervisi 6 bidang menu is positioned directly below kurikulum and before bimbingan konseling', function (string $role) {
    $user = User::factory()->create([
        'role' => $role,
        'roles' => [$role],
        'is_active' => true,
    ]);
    app(UserRoleSyncService::class)->syncUserRolesFromMasterData($user, [$role], $role, false);

    $html = $this->actingAs($user->fresh())
        ->withSession(['active_role' => $role])
        ->get(route('dashboard'))
        ->assertOk()
        ->getContent();

    $desktopStart = strpos($html, 'id="desktop-sidebar"');
    $desktopEnd = strpos($html, '</aside>', $desktopStart);
    $mobileStart = strpos($html, 'id="mobile-drawer"');
    $mobileEnd = strpos($html, '</aside>', $mobileStart);
    expect($desktopStart)->not->toBeFalse()
        ->and($desktopEnd)->not->toBeFalse()
        ->and($mobileStart)->not->toBeFalse()
        ->and($mobileEnd)->not->toBeFalse();

    $desktopSidebar = substr($html, $desktopStart, $desktopEnd - $desktopStart);
    $mobileDrawer = substr($html, $mobileStart, $mobileEnd - $mobileStart);

    foreach ([$desktopSidebar, $mobileDrawer] as $navHtml) {
        $kurikulumPos = strpos($navHtml, 'Rapor Kurnas');
        $supervisiPos = strpos($navHtml, 'Supervisi 6 Bidang');
        $bkPos = strpos($navHtml, 'Bimbingan Konseling');
        $belPos = strpos($navHtml, 'Bel Sekolah');

        expect($kurikulumPos)->not->toBeFalse()
            ->and($supervisiPos)->not->toBeFalse()
            ->and($bkPos)->not->toBeFalse()
            ->and($belPos)->not->toBeFalse()
            ->and($kurikulumPos)->toBeLessThan($supervisiPos)
            ->and($supervisiPos)->toBeLessThan($bkPos)
            ->and($supervisiPos)->toBeLessThan($belPos);
    }
})->with([
    'super_admin',
    'admin',
    'kepala_sekolah',
]);

test('role titles never double guru prefix and resolve homeroom plus co-pembina extracurricular cleanly', function () {
    $teacherUser = User::factory()->create([
        'name' => 'Rahmat Hidayat, S.Kom.',
        'role' => 'guru',
        'roles' => ['guru'],
    ]);

    $leadUser = User::factory()->create([
        'name' => 'Burhanudin Yusuf, S.Kom.',
        'role' => 'guru',
        'roles' => ['guru'],
    ]);

    $teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'nip' => '198303242099011010',
        'name' => 'Rahmat Hidayat, S.Kom.',
        'gender' => 'L',
        'title' => 'Guru Informatika & Pembina Computer Club',
        'position' => 'Guru Mata Pelajaran',
        'employment_type' => 'Guru',
        'teaching_subject' => 'Informatika',
        'is_active' => true,
    ]);

    $leadTeacher = Teacher::create([
        'user_id' => $leadUser->id,
        'nip' => '199212042099011003',
        'name' => 'Burhanudin Yusuf, S.Kom.',
        'gender' => 'L',
        'title' => 'Guru Informatika & PKWU',
        'position' => 'Guru Mata Pelajaran',
        'employment_type' => 'Guru',
        'teaching_subject' => 'Informatika',
        'is_active' => true,
    ]);

    SchoolClass::create([
        'name' => 'XII Merdeka 7 Unit',
        'grade' => 'XII',
        'academic_year_id' => $this->academicYear->id,
        'homeroom_teacher_id' => $teacher->id,
    ]);

    $ekstra = Extracurricular::create([
        'code' => 'EKS-CC-UNIT',
        'name' => 'Computer Club Unit',
        'category' => 'Teknologi',
        'teacher_id' => $leadTeacher->id,
        'is_active' => true,
    ]);
    $ekstra->teachers()->sync([
        $leadTeacher->id => ['role' => 'Pembina Utama'],
        $teacher->id => ['role' => 'Pembina'],
    ]);

    app(UserRoleSyncService::class)->syncForTeacher($teacher, true);
    $freshUser = $teacherUser->fresh(['roles', 'activeRole', 'teacher.homeroomClass', 'teacher.extracurriculars', 'teacher.ledExtracurriculars']);

    expect($freshUser->all_roles)->toContain('guru', 'wali_kelas', 'pembina_ekstra')
        ->and($freshUser->roles()->pluck('roles.name')->all())->toContain('guru', 'wali_kelas', 'pembina_ekstra')
        ->and($freshUser->getRoleTitleFor('guru'))->toBe('Guru Informatika')
        ->and($freshUser->getRoleTitleFor('guru'))->not->toContain('Guru Guru')
        ->and($freshUser->getRoleTitleFor('wali_kelas'))->toBe('Wali Kelas XII Merdeka 7 Unit')
        ->and($freshUser->getRoleTitleFor('pembina_ekstra'))->toBe('Pembina Computer Club Unit');

    $kepsekUser = User::factory()->create([
        'role' => 'kepala_sekolah',
        'roles' => ['kepala_sekolah', 'guru'],
    ]);
    Teacher::create([
        'user_id' => $kepsekUser->id,
        'nip' => '198009132099011005',
        'name' => 'Pian Sopian, S.Pd., MM.Pd.',
        'gender' => 'L',
        'title' => 'Kepala Sekolah',
        'position' => 'Kepala SMA Negeri 1 Lengkong',
        'employment_type' => 'Guru',
        'teaching_subject' => 'Kimia',
        'is_active' => true,
    ]);
    expect(RolePermissionMatrix::getRoleTitle('guru', $kepsekUser->fresh('teacher')))->toBe('Guru Kimia');
});

test('master data class and extracurricular updates stay synced across user management, profile, and multi role switcher', function () {
    $admin = User::factory()->create([
        'role' => 'super_admin',
        'roles' => ['super_admin'],
        'is_active' => true,
    ]);
    app(UserRoleSyncService::class)->syncUserRolesFromMasterData($admin, ['super_admin'], 'super_admin', false);

    $teacherUser = User::factory()->create([
        'name' => 'Rahmat Sync Test, S.Kom.',
        'username' => '198303242099011010',
        'nip' => '198303242099011010',
        'email' => 'rahmat.sync@sman1lengkong.sch.id',
        'role' => 'guru',
        'roles' => ['guru'],
        'is_active' => true,
    ]);
    $teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'nip' => '198303242099011010',
        'name' => 'Rahmat Sync Test, S.Kom.',
        'gender' => 'L',
        'title' => 'Guru Informatika & Pembina Computer Club',
        'position' => 'Guru Mata Pelajaran',
        'employment_type' => 'Guru',
        'teaching_subject' => 'Informatika',
        'is_active' => true,
    ]);
    $otherTeacherUser = User::factory()->create(['role' => 'guru', 'roles' => ['guru'], 'is_active' => true]);
    $otherTeacher = Teacher::create([
        'user_id' => $otherTeacherUser->id,
        'nip' => '199001012099011001',
        'name' => 'Guru Pengganti, S.Pd.',
        'gender' => 'L',
        'title' => 'Guru Matematika',
        'position' => 'Guru Mata Pelajaran',
        'employment_type' => 'Guru',
        'is_active' => true,
    ]);

    // 1. Assign homeroom class and extracurricular through Master Data endpoints
    $this->actingAs($admin)->post(route('master.classes.store'), [
        'name' => 'XII Merdeka 7 Sync',
        'grade' => 'XII',
        'academic_year_id' => $this->academicYear->id,
        'homeroom_teacher_id' => $teacher->id,
    ])->assertRedirect();

    $class = SchoolClass::where('name', 'XII Merdeka 7 Sync')->firstOrFail();

    $this->actingAs($admin)->post(route('master.extracurriculars.store'), [
        'code' => 'EKS-CC-TEST',
        'name' => 'Computer Club Sync',
        'category' => 'Teknologi',
        'teacher_id' => $otherTeacher->id,
        'teacher_ids' => [$otherTeacher->id, $teacher->id],
        'is_active' => 1,
    ])->assertRedirect();

    $teacherUser->refresh();
    expect($teacherUser->all_roles)->toContain('guru', 'wali_kelas', 'pembina_ekstra')
        ->and($teacherUser->roles()->pluck('roles.name')->all())->toContain('guru', 'wali_kelas', 'pembina_ekstra');

    // 2. Verify User Profile, Multi-Role Switcher Bar, Master PTK, and Manajemen Pengguna all show exact synced titles
    $this->actingAs($teacherUser)
        ->get(route('profile'))
        ->assertOk()
        ->assertSee('Guru Informatika', false)
        ->assertSee('Wali Kelas XII Merdeka 7 Sync', false)
        ->assertSee('Pembina Computer Club Sync', false)
        ->assertDontSee('Guru Guru', false);

    $this->actingAs($teacherUser)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Wali Kelas XII Merdeka 7 Sync', false)
        ->assertSee('Pembina Computer Club Sync', false)
        ->assertDontSee('Guru Guru', false);

    $this->actingAs($admin)
        ->get(route('master.teachers', ['search' => '198303242099011010']))
        ->assertOk()
        ->assertSee('Wali Kelas XII Merdeka 7 Sync', false)
        ->assertSee('Pembina Computer Club Sync', false)
        ->assertDontSee('Guru Guru', false);

    $this->actingAs($admin)
        ->get(route('master.users', ['search' => '198303242099011010']))
        ->assertOk()
        ->assertSee('Wali Kelas XII Merdeka 7 Sync', false)
        ->assertSee('Pembina Computer Club Sync', false)
        ->assertDontSee('Guru Guru', false);

    // 3. Reassign homeroom teacher away and remove from extracurricular -> wali_kelas & pembina_ekstra pruned cleanly
    $this->actingAs($admin)->put(route('master.classes.update', $class), [
        'name' => 'XII Merdeka 7 Sync',
        'grade' => 'XII',
        'academic_year_id' => $this->academicYear->id,
        'homeroom_teacher_id' => $otherTeacher->id,
    ])->assertRedirect();

    $ekstra = Extracurricular::where('code', 'EKS-CC-TEST')->firstOrFail();
    $this->actingAs($admin)->put(route('master.extracurriculars.update', $ekstra->id), [
        'code' => 'EKS-CC-TEST',
        'name' => 'Computer Club Sync',
        'category' => 'Teknologi',
        'teacher_id' => $otherTeacher->id,
        'teacher_ids' => [$otherTeacher->id],
        'is_active' => 1,
    ])->assertRedirect();

    $teacherUser->refresh();
    $otherTeacherUser->refresh();
    expect($teacherUser->all_roles)->not->toContain('wali_kelas')
        ->and($teacherUser->all_roles)->not->toContain('pembina_ekstra')
        ->and($teacherUser->roles()->pluck('roles.name')->all())->toBe(['guru'])
        ->and($otherTeacherUser->all_roles)->toContain('guru', 'wali_kelas', 'pembina_ekstra');

    // 4. Editing user via Manajemen Pengguna with sync_roles keeps Master Data roles accurate and assigns extra roles
    $roleKurikulumId = Role::where('name', 'wakasek_kurikulum')->value('id');
    $this->actingAs($admin)->put(route('master.users.update', $otherTeacherUser), [
        'name' => $otherTeacherUser->name,
        'username' => $otherTeacherUser->username,
        'email' => $otherTeacherUser->email,
        'role' => 'guru',
        'role_ids' => [$roleKurikulumId],
        'sync_roles' => '1',
        'sync_extracurriculars' => '1',
        'extracurricular_ids' => [$ekstra->id],
        'is_active' => '1',
    ])->assertRedirect();

    $otherTeacherUser->refresh();
    expect($otherTeacherUser->all_roles)->toContain('guru', 'wakasek_kurikulum', 'wali_kelas', 'pembina_ekstra')
        ->and($otherTeacherUser->roles()->pluck('roles.name')->all())->toContain('guru', 'wakasek_kurikulum', 'wali_kelas', 'pembina_ekstra');
});

test('header layout prevents overlap or horizontal clipping and provides kiosk style auto display scaler', function () {
    $user = User::factory()->create([
        'role' => 'wakasek_kurikulum',
        'roles' => ['guru', 'wakasek_kurikulum'],
        'is_active' => true,
    ]);
    app(UserRoleSyncService::class)->syncUserRolesFromMasterData($user, ['guru', 'wakasek_kurikulum'], 'wakasek_kurikulum', false);

    $html = $this->actingAs($user->fresh())
        ->withSession(['active_role' => 'all_roles'])
        ->get(route('dashboard'))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('app-header-left')
        ->toContain('app-header-actions')
        ->toContain('btnAppDisplayZoom')
        ->toContain('applyAppAutoScaling')
        ->toContain('adjustHeaderLayout')
        ->toContain('overflow-x-clip')
        ->toContain('flex-wrap');
});

test('website content agenda tab is enabled for all requested leadership, koordinator, pembina, and bk roles', function (string $role) {
    $user = User::factory()->create([
        'role' => $role,
        'roles' => [$role],
        'is_active' => true,
    ]);
    app(UserRoleSyncService::class)->syncUserRolesFromMasterData($user, [$role], $role, false);

    $freshUser = $user->fresh();
    expect($freshUser->canManageWebsiteContent())->toBeTrue()
        ->and($freshUser->allowedWebsiteContentTabs())->toBe(['news', 'agendas'])
        ->and($freshUser->canAccessWebsiteContentTab('news'))->toBeTrue()
        ->and($freshUser->canAccessWebsiteContentTab('agendas'))->toBeTrue()
        ->and($freshUser->canAccessWebsiteContentTab('hero'))->toBeFalse();

    $this->actingAs($freshUser)
        ->withSession(['active_role' => $role])
        ->get(route('master.website_content', ['tab' => 'agendas']))
        ->assertOk()
        ->assertSee('Berita & Kabar', false)
        ->assertSee('Agenda', false)
        ->assertSee('Tambah Agenda Baru', false);

    $this->actingAs($freshUser)
        ->withSession(['active_role' => $role])
        ->post(route('master.website_content.agenda.store'), [
            'agenda_title' => 'Agenda Uji Role '.$role,
            'agenda_date' => '2026-12-20',
            'agenda_tag' => 'Kegiatan',
            'agenda_description' => 'Pengujian pembuatan agenda website untuk role '.$role,
        ])
        ->assertRedirect(route('master.website_content', ['tab' => 'agendas']));
})->with([
    'wakasek_kurikulum',
    'wakasek_sarpras',
    'wakasek_humas',
    'wakasek_kesiswaan',
    'koordinator_bk',
    'koordinator_keagamaan',
    'pembina_ekstra',
    'bk',
    'guru_bk',
]);

test('pure teacher role only accesses news tab on website content and cannot access agendas directly', function () {
    $guru = User::factory()->create([
        'role' => 'guru',
        'roles' => ['guru'],
        'is_active' => true,
    ]);
    app(UserRoleSyncService::class)->syncUserRolesFromMasterData($guru, ['guru'], 'guru', false);

    $freshGuru = $guru->fresh();
    expect($freshGuru->allowedWebsiteContentTabs())->toBe(['news'])
        ->and($freshGuru->canAccessWebsiteContentTab('agendas'))->toBeFalse();

    $this->actingAs($freshGuru)
        ->withSession(['active_role' => 'guru'])
        ->get(route('master.website_content', ['tab' => 'agendas']))
        ->assertStatus(403);
});

test('guru role title strips pembina or wakasek suffix even when not assigned and runtime middleware auto-links profiles', function () {
    $unassignedPembinaUser = User::factory()->create([
        'name' => 'Tanpa Pembina, S.Kom.',
        'username' => '198303242099011099',
        'nip' => '198303242099011099',
        'role' => 'guru',
        'roles' => ['guru'],
        'is_active' => true,
    ]);
    Teacher::create([
        'user_id' => null, // deliberately unlinked to test runtime NIP auto-linking
        'nip' => '198303242099011099',
        'name' => 'Tanpa Pembina, S.Kom.',
        'gender' => 'L',
        'title' => 'Guru Informatika & Pembina Computer Club',
        'position' => 'Guru Mata Pelajaran',
        'employment_type' => 'Guru',
        'teaching_subject' => 'Informatika',
        'is_active' => true,
    ]);

    app(EnsureMasterRolesSynced::class)->syncIfStale();

    $synced = $unassignedPembinaUser->fresh(['teacher', 'roles']);
    expect($synced->teacher)->not->toBeNull()
        ->and($synced->all_roles)->toBe(['guru'])
        ->and($synced->getRoleTitleFor('guru'))->toBe('Guru Informatika')
        ->and($synced->getRoleTitleFor('guru'))->not->toContain('Pembina');
});
