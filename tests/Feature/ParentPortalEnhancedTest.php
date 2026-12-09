<?php

use App\Models\SchoolIdentity;
use App\Models\SchoolSetting;
use App\Models\Student;
use Illuminate\Support\Facades\Storage;

test('parent portal public page renders successfully with all tabs without authentication', function () {
    $response = $this->get(route('parent.portal'));
    $response->assertStatus(200);
    $response->assertSee('Portal Orang Tua');
    $response->assertSee('Tanpa Login');

    $student = Student::where('is_active', true)->whereNotNull('nisn')->first();
    if ($student) {
        $responseWithNisn = $this->get(route('parent.portal', ['nisn' => $student->nisn]));
        $responseWithNisn->assertStatus(200);
        $responseWithNisn->assertSee($student->name);
        $responseWithNisn->assertSee('Riwayat Presensi');
        $responseWithNisn->assertSee('7 Kebiasaan Anak Hebat');
        $responseWithNisn->assertSee('Ibadah');
        $responseWithNisn->assertSee('Tahfidz');
        $responseWithNisn->assertSee('Rapor Kurnas');
        $responseWithNisn->assertSee('Bimbingan');
        $responseWithNisn->assertSee('Psikotes');
        $responseWithNisn->assertSee('Pustaka');
        $responseWithNisn->assertSee('Literasi');
        $responseWithNisn->assertSee('Jadwal');
        $responseWithNisn->assertSee('Agenda KBM');
    }
});

test('parent portal displays official school logo from Master Data Logo instead of 1LE text badge', function () {
    Storage::fake('public');
    $fakeLogoPath = 'branding/logo_test_ortu.png';
    Storage::disk('public')->put($fakeLogoPath, 'fake-png-content');

    SchoolSetting::set('school_logo', $fakeLogoPath, 'branding', 'Logo test');
    SchoolIdentity::current()->update(['logo_path' => $fakeLogoPath]);

    $response = $this->get(route('parent.portal'));
    $response->assertOk()
        ->assertSee('storage/'.$fakeLogoPath, false)
        ->assertSee('<img src="', false)
        ->assertDontSee(">\n                            1LE\n", false);
});

test('parent portal falls back cleanly to official images/logo.png when no custom Master Data Logo is uploaded', function () {
    SchoolSetting::where('key', 'school_logo')->delete();
    SchoolIdentity::current()->update(['logo_path' => null]);

    $response = $this->get(route('parent.portal'));
    $response->assertOk()
        ->assertSee('images/logo.png', false)
        ->assertDontSee(">\n                            1LE\n", false);
});
