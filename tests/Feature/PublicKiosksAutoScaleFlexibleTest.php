<?php

use App\Models\SchoolIdentity;
use App\Models\SchoolSetting;
use Illuminate\Support\Facades\Storage;

test('all six public kiosks and forms expose flexible layouts and reusable Auto-Scale engine like Kios TV', function () {
    Storage::fake('public');
    $fakeLogo = 'branding/logo_kiosk_auto.png';
    Storage::disk('public')->put($fakeLogo, 'png-bytes');
    SchoolSetting::set('school_logo', $fakeLogo, 'branding', 'Test logo');
    SchoolIdentity::current()->update(['logo_path' => $fakeLogo]);

    $targets = [
        [
            'url' => route('attendance.kiosk-satpam'),
            'storage_key' => 'kios_satpam_zoom_mode',
            'mode' => '"kiosk"',
            'extra_see' => ['KIOS POS SATPAM', 'lg:overflow-hidden', 'max-w-[1920px]'],
        ],
        [
            'url' => route('public.elections.booth'),
            'storage_key' => 'voting_booth_zoom_mode',
            'mode' => '"responsive"',
            'extra_see' => ['Bilik Suara E-Voting', 'max-w-[1600px]', 'storage/'.$fakeLogo],
        ],
        [
            'url' => route('library.guest_book.index'),
            'storage_key' => 'perpus_kiosk_zoom_mode',
            'mode' => '"kiosk"',
            'extra_see' => ['Buku Tamu Perpustakaan', 'lg:overflow-hidden', 'max-w-[1920px]'],
        ],
        [
            'url' => route('bk.tracer.public_form'),
            'storage_key' => 'tracer_alumni_zoom_mode',
            'mode' => '"responsive"',
            'extra_see' => ['Kuesioner Tracer Study Alumni', 'flex-wrap'],
        ],
        [
            'url' => route('bk.tracer.public_success'),
            'storage_key' => 'tracer_alumni_zoom_mode',
            'mode' => '"responsive"',
            'extra_see' => ['Terima Kasih, Alumni!'],
        ],
        [
            'url' => route('guests.kiosk'),
            'storage_key' => 'guests_kiosk_zoom_mode',
            'mode' => '"responsive"',
            'extra_see' => ['Buku Tamu Digital', 'max-w-[1600px]'],
        ],
        [
            'url' => route('complaints.create'),
            'storage_key' => 'complaints_zoom_mode',
            'mode' => '"responsive"',
            'extra_see' => ['Kanal Pengaduan', 'flex-wrap'],
        ],
        [
            'url' => route('complaints.track'),
            'storage_key' => 'complaints_zoom_mode',
            'mode' => '"responsive"',
            'extra_see' => ['Pelacakan Status Pengaduan Publik', 'flex-wrap'],
        ],
    ];

    foreach ($targets as $target) {
        $response = $this->get($target['url']);
        $response->assertOk()
            ->assertSee('data-auto-scale-toggle', false)
            ->assertSee('data-auto-scale-label', false)
            ->assertSee('data-auto-scale-fs-toggle', false)
            ->assertSee('window.__sisAutoScaler', false)
            ->assertSee($target['storage_key'], false)
            ->assertSee($target['mode'], false)
            ->assertSee('overflow-x-hidden', false);

        foreach ($target['extra_see'] as $needle) {
            $response->assertSee($needle, false);
        }
    }
});

test('public e-voting booth renders Master Data Logo instead of hardcoded 1LE badge', function () {
    Storage::fake('public');
    $fakeLogo = 'branding/logo_evoting_test.png';
    Storage::disk('public')->put($fakeLogo, 'png-bytes');
    SchoolSetting::set('school_logo', $fakeLogo, 'branding', 'Test logo');
    SchoolIdentity::current()->update(['logo_path' => $fakeLogo]);

    $this->get(route('public.elections.booth'))
        ->assertOk()
        ->assertSee('storage/'.$fakeLogo, false)
        ->assertDontSee(">\n                            1LE\n", false);
});
