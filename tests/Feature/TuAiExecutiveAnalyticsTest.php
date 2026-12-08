<?php

use App\Models\AiReport;
use App\Models\AiSetting;
use App\Models\Employee;
use App\Models\SchoolIdentity;
use App\Models\SchoolSetting;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AiAnalyticsService;
use Illuminate\Support\Facades\Http;

function createTuExecutiveUser(string $role = 'tu'): User
{
    return User::factory()->create([
        'role' => $role,
        'roles' => [$role],
    ]);
}

function isolateLocalAiMode(): void
{
    SchoolSetting::set('gemini_api_key', '');
    config(['services.gemini.api_key' => '']);

    $setting = AiSetting::current();
    $setting->update([
        'provider' => 'local_heuristic',
        'model' => 'local_heuristic',
        'api_key' => null,
        'api_endpoint' => null,
        'is_active' => false,
    ]);
}

test('unauthenticated user is redirected from ai executive endpoints and rejected on json', function () {
    $this->get(route('ai.index'))->assertRedirect(route('login'));
    $this->postJson(route('ai.generate'), ['module' => 'executive_headmaster'])->assertUnauthorized();
});

test('regular guru cannot access tu ai executive analytics', function () {
    $guru = createTuExecutiveUser('guru');

    $this->actingAs($guru)->get(route('ai.index'))->assertForbidden();
    $this->actingAs($guru)->postJson(route('ai.generate'), ['module' => 'executive_headmaster'])->assertForbidden();
});

test('authorized tu and kepala sekolah can access ai hub and tu dashboard modal triggers', function () {
    $kepsek = createTuExecutiveUser('kepala_sekolah');
    $tu = createTuExecutiveUser('tu');

    $this->actingAs($kepsek)
        ->get(route('ai.index'))
        ->assertOk()
        ->assertSee('SIS-SMA1LE AI Executive Analytics')
        ->assertSee('Eksekutif Kepsek')
        ->assertSee('Supervisi, CBT');

    $this->actingAs($tu)
        ->get(route('adm_tu.index'))
        ->assertOk()
        ->assertSee('AI Eksekutif')
        ->assertSee('Pusat Kajian AI (10 Modul)')
        ->assertSee('ANALISIS EKSEKUTIF DENGAN AI')
        ->assertSee('triggerAiAnalysis');

    $this->actingAs($kepsek)
        ->get(route('dashboard'))
        ->assertOk();
});

test('all ten executive modules generate grounded analytics cleanly without legacy tables', function () {
    Http::preventStrayRequests();
    isolateLocalAiMode();

    $tu = createTuExecutiveUser('tu');

    expect(AiAnalyticsService::SUPPORTED_MODULES)->toHaveCount(10);

    foreach (AiAnalyticsService::SUPPORTED_MODULES as $module) {
        $response = $this->actingAs($tu)->postJson(route('ai.generate'), [
            'module' => $module,
            'period' => 'Tahun Ajaran 2026/2027',
            'focus_prompt' => "Sorot indikator prioritas modul {$module}.",
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'module',
                    'module_label',
                    'period',
                    'engine_used',
                    'latency_ms',
                    'health_score',
                    'focus_prompt',
                    'created_at',
                    'executive_summary',
                    'key_findings',
                    'conclusions',
                    'issues_identified',
                    'recommendations',
                    'action_plan',
                    'supporting_data',
                    'show_url',
                    'print_url',
                ],
            ]);

        expect($response->json('data.module'))->toBe($module)
            ->and($response->json('data.health_score'))->toBeInt()->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(100)
            ->and(strlen((string) $response->json('data.executive_summary')))->toBeGreaterThan(20)
            ->and($response->json('data.focus_prompt'))->toBe("Sorot indikator prioritas modul {$module}.");

        $this->assertDatabaseHas('ai_reports', [
            'id' => $response->json('data.id'),
            'module' => $module,
            'focus_prompt' => "Sorot indikator prioritas modul {$module}.",
        ]);
    }
});

test('ai generate validates module whitelist and rejects unknown module with 422', function () {
    $tu = createTuExecutiveUser('tu');

    $this->actingAs($tu)
        ->postJson(route('ai.generate'), ['module' => 'unknown_module'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['module']);
});

test('gemini cascade parses markdown json, normalizes bullets, and falls back gracefully on upstream outage', function () {
    Http::preventStrayRequests();

    $tu = createTuExecutiveUser('kepala_sekolah');

    AiSetting::current()->update([
        'provider' => 'gemini',
        'model' => 'gemini-3.5-flash-lite',
        'api_key' => 'test-gemini-key-123',
        'temperature' => 0.4,
        'max_tokens' => 4096,
        'is_active' => true,
    ]);

    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent*' => Http::response(['error' => 'Overloaded'], 503),
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-lite-latest:generateContent*' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [[
                        'text' => "```json\n".json_encode([
                            'executive_summary' => 'Kondisi tata usaha dan kedisiplinan SMA Negeri 1 Lengkong stabil dengan skor operasional baik.',
                            'key_findings' => ['Data siswa aktif dan GTK tersinkronisasi penuh.', 'Arus kas dan persuratan terpantau real-time.'],
                            'conclusions' => 'Tata kelola administrasi sekolah berada pada jalur akuntabel.',
                            'issues_identified' => ['Masih terdapat item gudang mendekati stok minimum.'],
                            'recommendations' => ['Lakukan pengadaan rutin ATK dan pengecekan disposisi harian.'],
                            'action_plan' => ['Minggu 1: Konsolidasi GTK & sarpras.', 'Minggu 2: Audit realisasi BOSP.'],
                        ])."\n```",
                    ]],
                ],
            ]],
        ], 200),
    ]);

    $successRes = $this->actingAs($tu)->postJson(route('ai.generate'), [
        'module' => 'executive_headmaster',
        'period' => 'Semester Genap',
    ]);

    $successRes->assertOk()->assertJsonPath('success', true);
    expect($successRes->json('data.engine_used'))->toContain('gemini-flash-lite-latest')
        ->and($successRes->json('data.executive_summary'))->toContain('stabil')
        ->and($successRes->json('data.key_findings'))->toContain('Data siswa aktif');
});

test('external gemini upstream outage falls back seamlessly to local grounded engine', function () {
    Http::preventStrayRequests();

    $tu = createTuExecutiveUser('kepala_sekolah');

    AiSetting::current()->update([
        'provider' => 'gemini',
        'model' => 'gemini-3.5-flash-lite',
        'api_key' => 'test-gemini-key-123',
        'temperature' => 0.4,
        'max_tokens' => 4096,
        'is_active' => true,
    ]);

    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response(['error' => 'Service unavailable'], 500),
    ]);

    $fallbackRes = $this->actingAs($tu)->postJson(route('ai.generate'), [
        'module' => 'kepegawaian',
        'period' => 'Triwulan II',
    ]);

    $fallbackRes->assertOk()->assertJsonPath('success', true);
    expect($fallbackRes->json('data.engine_used'))->toContain('SIS-SMA1LE Grounded Heuristic Engine')
        ->and(strlen((string) $fallbackRes->json('data.executive_summary')))->toBeGreaterThan(20);
});

test('html submit redirects to report detail, print renders cleanly, and report can be archived and deleted', function () {
    Http::preventStrayRequests();
    isolateLocalAiMode();

    $tu = createTuExecutiveUser('tu');

    $generateResponse = $this->actingAs($tu)->post(route('ai.generate'), [
        'module' => 'persuratan',
        'period' => 'Bulan Desember 2026',
        'focus_prompt' => 'Cek surat masuk belum terdisposisi',
    ]);

    $report = AiReport::latest('id')->first();
    expect($report)->not->toBeNull();

    $generateResponse->assertRedirect(route('ai.show', $report));

    $this->actingAs($tu)
        ->get(route('ai.show', $report))
        ->assertOk()
        ->assertSee('Cek surat masuk belum terdisposisi')
        ->assertSee((string) $report->health_score);

    $this->actingAs($tu)
        ->get(route('ai.print', $report))
        ->assertOk()
        ->assertSee($report->module_label);

    $this->actingAs($tu)
        ->post(route('ai.archive', $report))
        ->assertRedirect();

    $this->assertDatabaseHas('archives', [
        'category' => 'Laporan Eksekutif',
        'origin_unit' => 'Pimpinan Sekolah / Tata Usaha',
        'location_rack' => 'Digital Vault AI',
    ]);

    $this->actingAs($tu)
        ->delete(route('ai.destroy', $report))
        ->assertRedirect(route('ai.index'));

    $this->assertDatabaseMissing('ai_reports', ['id' => $report->id]);
});

test('ai settings update and gemini connection test endpoint work properly', function () {
    Http::preventStrayRequests();

    $admin = createTuExecutiveUser('admin');

    $this->actingAs($admin)
        ->put(route('ai.settings.update'), [
            'provider' => 'gemini',
            'model' => 'gemini-3.5-flash-lite',
            'api_key' => 'sample-secret-key',
            'temperature' => '0.35',
            'max_tokens' => 4096,
            'is_active' => '1',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $setting = AiSetting::current();
    expect($setting->provider)->toBe('gemini')
        ->and($setting->model)->toBe('gemini-3.5-flash-lite')
        ->and($setting->is_active)->toBeTrue()
        ->and((int) $setting->max_tokens)->toBe(4096);

    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent*' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [['text' => 'Siap.']],
                ],
            ]],
        ], 200),
    ]);

    $this->actingAs($admin)
        ->postJson(route('ai.test-connection'), [
            'model' => 'gemini-3.5-flash-lite',
            'api_key' => 'sample-secret-key',
        ])
        ->assertOk()
        ->assertJson([
            'success' => true,
            'model' => 'gemini-3.5-flash-lite',
        ]);
});

test('operational health score calculation stays bounded between 0 and 100', function () {
    [$score, $label] = AiAnalyticsService::calculateOperationalHealthScore('executive_headmaster', [
        'today_attendance_rate_pct' => 96,
        'pending_dispositions' => 0,
        'budget_absorption_pct' => 75,
        'unpaid_taxes' => 0,
        'low_stock_goods' => 0,
        'open_complaints' => 0,
        'pending_leaves' => 0,
    ]);

    expect($score)->toBeInt()->toBeGreaterThanOrEqual(80)->toBeLessThanOrEqual(100)
        ->and($label)->toBeString()->not->toBeEmpty();
});

test('ai print and admin print views resolve Kepala Tata Usaha from Master Data position Kepala Urusan', function () {
    Http::preventStrayRequests();
    isolateLocalAiMode();

    $kaurUser = createTuExecutiveUser('kepala_administrasi');

    // Pastikan Master Data memiliki entri berjabatan Kepala Urusan (seeded atau baru)
    $existingTeacher = Teacher::where('position', 'like', '%Kepala Urusan%')->first();
    if (! $existingTeacher) {
        $kaurUser->update([
            'name' => 'Rachmat Sugiarto, A.Md.',
            'nip' => '198112282025211059',
        ]);

        Teacher::create([
            'user_id' => $kaurUser->id,
            'name' => 'Rachmat Sugiarto, A.Md.',
            'nip' => '198112282025211059',
            'position' => 'Kepala Urusan Tata Usaha (Kaur TU)',
            'additional_tasks' => 'Kepala Urusan Tata Usaha, Operator Dapodik & Staf Kepegawaian',
            'employment_status' => 'PPPK',
            'is_active' => true,
        ]);

        Employee::create([
            'user_id' => $kaurUser->id,
            'name' => 'Rachmat Sugiarto, A.Md.',
            'nip' => '198112282025211059',
            'employment_type' => 'Tenaga Kependidikan',
            'employment_status' => 'PPPK',
            'position' => 'Kepala Urusan Tata Usaha (Kaur TU)',
            'additional_tasks' => 'Kepala Urusan Tata Usaha, Operator Dapodik & Staf Kepegawaian',
            'is_active' => true,
        ]);
    }

    $resolved = Teacher::getKepalaTataUsaha();
    expect($resolved['name'])->not->toBeEmpty()
        ->and($resolved['name'])->not->toBe('Kepala Urusan Tata Usaha')
        ->and($resolved['nip'])->not->toBe('-');

    $this->actingAs($kaurUser)->post(route('ai.generate'), [
        'module' => 'executive_headmaster',
        'period' => 'Desember 2026',
    ]);

    $report = AiReport::latest('id')->firstOrFail();

    $this->actingAs($kaurUser)
        ->get(route('ai.print', $report))
        ->assertOk()
        ->assertSee('Kepala Tata Usaha')
        ->assertSee($resolved['name'])
        ->assertSee($resolved['nip'])
        ->assertSee('max-height: 205px');

    $school = SchoolIdentity::current();
    $pensiunHtml = view('employees.books.kontrol_pensiun_print', [
        'school' => $school,
        'employees' => collect(),
    ])->render();

    expect($pensiunHtml)->toContain($resolved['name'])
        ->toContain($resolved['nip'])
        ->not->toContain('<u>..</u>');

    $diklatHtml = view('employees.books.kontrol_diklat_print', [
        'school' => $school,
        'trainings' => collect(),
        'selectedYear' => now()->year,
    ])->render();

    expect($diklatHtml)->toContain($resolved['name'])
        ->toContain($resolved['nip'])
        ->not->toContain('<u>..</u>');
});

test('Teacher::getKepalaTataUsaha resolves Employee-only Master Data with Kepala Urusan position', function () {
    Teacher::query()->delete();
    Employee::query()->delete();

    Employee::create([
        'name' => 'Asep Sunandar, S.AP',
        'nip' => '198405052010011009',
        'employment_type' => 'Tenaga Kependidikan',
        'employment_status' => 'PNS',
        'position' => 'Kepala Urusan Administrasi Tata Usaha',
        'is_active' => true,
    ]);

    $resolved = Teacher::getKepalaTataUsaha();
    expect($resolved['name'])->toBe('ASEP SUNANDAR, S.AP')
        ->and($resolved['nip'])->toBe('198405052010011009');
});
