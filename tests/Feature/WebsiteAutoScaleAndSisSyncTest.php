<?php

use App\Models\QuranTadarusLog;
use App\Models\User;

test('public school website renders adaptive auto-scaling engine like kiosk tv and all latest sis-sma1le modules', function () {
    $response = $this->get(route('website.home'));

    $response->assertSuccessful();

    // Kontrol Skala Otomatis ("Auto") ala Kios TV & Anti-Clipping Header
    $response->assertSee('btnWebsiteDisplayZoom', false);
    $response->assertSee('websiteZoomLabel', false);
    $response->assertSee('mobileZoomLabel', false);
    $response->assertSee('applyWebsiteAutoScaling()', false);
    $response->assertSee('cycleWebsiteDisplayZoom()', false);
    $response->assertSee('adjustWebsiteHeaderLayout()', false);
    $response->assertSee('adjustWebsiteTopBar()', false);
    $response->assertSee('website-top-pills', false);
    $response->assertSee('btnAsideOverflowPills', false);
    $response->assertSee('toggleWebsiteFullscreen()', false);
    $response->assertSee('website_display_zoom_mode', false);
    $response->assertSee('2xl:max-w-[96rem]', false);
    $response->assertDontSee('2xl:max-w-[1536px]', false);
    $response->assertSee('role-hub-tabs', false);

    // 8 Pilar Terbaru SIS-SMA1LE & Ekosistem Kios + E-Voting
    $response->assertSee('LMS, CBT Anti-Curang & Rapor Kurnas');
    $response->assertSee('Supervisi 6 Bidang');
    $response->assertSee('Presensi 5 Metode & Izin Gerbang');
    $response->assertSee('Kios Pos Satpam');
    $response->assertSee('Tadarus 30 Juz, Tahfidz & 7 KAIH');
    $response->assertSee('Piagam Tadarus');
    $response->assertSee('Piagam Duta Literasi');
    $response->assertSee('E-Voting OSIS, MPK & Bilik Suara');
    $response->assertSee('TU BOSP, Kios TV & Portal Ortu');
    $response->assertSee('Display Kios TV Auto');
    $response->assertSee('Portal Orang Tua (Cek NISN)');

    // Route layanan publik terbaru tanpa login
    $response->assertSee(route('public.elections.monitor'), false);
    $response->assertSee(route('public.elections.booth'), false);
    $response->assertSee(route('quran.index'), false);
    $response->assertSee(route('attendance.kiosk-satpam'), false);
    $response->assertSee(route('parent.portal'), false);

    // Elemen sinkronisasi real-time Hero & Pembiasaan
    $response->assertSee('live-hero-cbt', false);
    $response->assertSee('live-hero-tadarus', false);
    $response->assertSee('live-hero-books', false);
    $response->assertSee('live-hero-elections', false);
    $response->assertSee('live-stat-tadarus', false);
});

test('website live stats endpoint accurately aggregates verified tadarus verses and latest sis module counters', function () {
    $user = User::factory()->create();

    QuranTadarusLog::create([
        'user_id' => $user->id,
        'participant_group' => QuranTadarusLog::GROUP_SISWA,
        'surah_number' => 78,
        'surah_name' => 'An-Naba',
        'juz_number' => 30,
        'ayah_start' => 1,
        'ayah_end' => 40,
        'total_ayahs' => 40,
        'reading_mode' => QuranTadarusLog::MODE_DIGITAL,
        'started_at' => now()->subMinutes(10),
        'completed_at' => now(),
        'reading_date' => now()->toDateString(),
        'active_seconds' => 300,
        'verification_status' => QuranTadarusLog::STATUS_VERIFIED,
    ]);

    QuranTadarusLog::create([
        'user_id' => $user->id,
        'participant_group' => QuranTadarusLog::GROUP_GURU,
        'surah_number' => 79,
        'surah_name' => "An-Nazi'at",
        'juz_number' => 30,
        'ayah_start' => 1,
        'ayah_end' => 46,
        'total_ayahs' => 46,
        'reading_mode' => QuranTadarusLog::MODE_CETAK,
        'started_at' => now()->subMinutes(15),
        'completed_at' => now(),
        'reading_date' => now()->toDateString(),
        'active_seconds' => 420,
        'verification_status' => QuranTadarusLog::STATUS_APPROVED,
    ]);

    // Data ditolak tidak boleh terhitung sebagai ayat valid
    QuranTadarusLog::create([
        'user_id' => $user->id,
        'participant_group' => QuranTadarusLog::GROUP_SISWA,
        'surah_number' => 80,
        'surah_name' => 'Abasa',
        'juz_number' => 30,
        'ayah_start' => 1,
        'ayah_end' => 42,
        'total_ayahs' => 42,
        'reading_mode' => QuranTadarusLog::MODE_CETAK,
        'started_at' => now()->subMinutes(20),
        'completed_at' => now(),
        'reading_date' => now()->toDateString(),
        'active_seconds' => 30,
        'verification_status' => QuranTadarusLog::STATUS_REJECTED,
    ]);

    $statsResponse = $this->getJson(route('website.live_stats'));

    $statsResponse->assertSuccessful()
        ->assertJsonPath('status', 'success')
        ->assertJsonStructure([
            'status',
            'server_time',
            'student_count',
            'teacher_count',
            'class_count',
            'extracurricular_count',
            'cbt_exams_count',
            'elections_count',
            'supervisions_count',
            'tadarus_verses_count',
            'tadarus_logs_count',
        ]);

    expect((int) $statsResponse->json('tadarus_verses_count'))->toBe(86);
    expect((int) $statsResponse->json('tadarus_logs_count'))->toBe(2);

    $homeResponse = $this->get(route('website.home'));
    $homeResponse->assertSuccessful();
    $homeResponse->assertSee('86+');
});
