<?php

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\QuranTadarusLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\QuranTadarusService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 3, 7, 30, 0, 'Asia/Jakarta'));

    // Cache Al-Fatihah (Surah 1) deterministically agar unit/feature test cepat dan bebas ketergantungan internet
    Cache::put('quran_surah_detail_v5_1', [
        'number' => 1,
        'number_arabic' => '١',
        'name' => 'Al-Fatihah',
        'arabic' => 'الفاتحة',
        'translation' => 'Pembukaan',
        'revelation' => 'Makkiyah',
        'ayah_count' => 7,
        'ayah_count_arabic' => '٧',
        'description' => 'Surat pembuka dalam Al-Qur\'an.',
        'audio_full' => 'https://example.com/001.mp3',
        'audio_options' => [],
        'prev_surah' => null,
        'next_surah' => ['number' => 2, 'name' => 'Al-Baqarah'],
        'verses' => [
            ['number' => 1, 'number_arabic' => '١', 'arabic' => 'بِسْمِ اللّٰهِ الرَّحْمٰنِ الرَّحِيْمِ', 'latin' => 'Bismillahirrahmanirrahim', 'translation' => 'Dengan nama Allah Yang Maha Pengasih lagi Maha Penyayang.', 'audio' => null],
            ['number' => 2, 'number_arabic' => '٢', 'arabic' => 'اَلْحَمْدُ لِلّٰهِ رَبِّ الْعٰلَمِيْنَ', 'latin' => 'Alhamdulillahi rabbil alamin', 'translation' => 'Segala puji bagi Allah, Tuhan seluruh alam.', 'audio' => null],
            ['number' => 3, 'number_arabic' => '٣', 'arabic' => 'الرَّحْمٰنِ الرَّحِيْمِ', 'latin' => 'Arrahmanirrahim', 'translation' => 'Yang Maha Pengasih lagi Maha Penyayang.', 'audio' => null],
            ['number' => 4, 'number_arabic' => '٤', 'arabic' => 'مٰلِكِ يَوْمِ الدِّيْنِ', 'latin' => 'Maliki yaumiddin', 'translation' => 'Pemilik hari pembalasan.', 'audio' => null],
            ['number' => 5, 'number_arabic' => '٥', 'arabic' => 'اِيَّاكَ نَعْبُدُ وَاِيَّاكَ نَسْتَعِيْنُ', 'latin' => 'Iyyaka na\'budu wa iyyaka nasta\'in', 'translation' => 'Hanya kepada Engkaulah kami menyembah dan hanya kepada Engkaulah kami mohon pertolongan.', 'audio' => null],
            ['number' => 6, 'number_arabic' => '٦', 'arabic' => 'اِهْدِنَا الصِّرَاطَ الْمُسْتَقِيْمَ', 'latin' => 'Ihdinas siratal mustaqim', 'translation' => 'Tunjukilah kami jalan yang lurus,', 'audio' => null],
            ['number' => 7, 'number_arabic' => '٧', 'arabic' => 'صِرَاطَ الَّذِيْنَ اَنْعَمْتَ عَلَيْهِمْ غَيْرِ الْمَغْضُوْبِ عَلَيْهِمْ وَلَا الضَّاۤلِّيْنَ', 'latin' => 'Siratal lazina an\'amta alaihim', 'translation' => '(yaitu) jalan orang-orang yang telah Engkau beri nikmat kepadanya, bukan mereka yang dimurkai dan bukan pula yang sesat.', 'audio' => null],
        ],
    ], now()->addHour());

    Cache::put('quran_surah_tafsir_v3_1', [
        1 => 'Penjelasan ringkas ayat pertama.',
    ], now()->addHour());
});

afterEach(function () {
    Carbon::setTestNow();
});

test('semua unsur warga sekolah (siswa, guru, kepala sekolah, staf tu) dapat membuka halaman tadarus dan alquran digital', function () {
    $class = SchoolClass::create(['name' => 'X Merdeka 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'is_active' => true]);

    $siswa = User::factory()->create(['name' => 'Siswa Tadarus', 'role' => 'siswa', 'roles' => ['siswa'], 'is_active' => true]);
    Student::create([
        'user_id' => $siswa->id,
        'nis' => '2526001',
        'nisn' => '0099001101',
        'name' => 'Siswa Tadarus',
        'gender' => 'L',
        'class_id' => $class->id,
        'current_class_level' => 'X',
        'current_rombel' => 'X Merdeka 1',
        'is_active' => true,
    ]);

    $guru = User::factory()->create(['name' => 'Guru PAI', 'role' => 'guru', 'roles' => ['guru'], 'is_active' => true]);
    $kepsek = User::factory()->create(['name' => 'Kepala Sekolah', 'role' => 'kepala_sekolah', 'roles' => ['kepala_sekolah'], 'is_active' => true]);
    $tu = User::factory()->create(['name' => 'Staf Tata Usaha', 'role' => 'tu', 'roles' => ['tu'], 'is_active' => true]);

    expect(QuranTadarusLog::resolveParticipantGroup($siswa))->toBe('siswa');
    expect(QuranTadarusLog::resolveParticipantGroup($guru))->toBe('guru');
    expect(QuranTadarusLog::resolveParticipantGroup($kepsek))->toBe('kepala_sekolah');
    expect(QuranTadarusLog::resolveParticipantGroup($tu))->toBe('tu');

    foreach ([$siswa, $guru, $kepsek, $tu] as $user) {
        $this->actingAs($user)
            ->get(route('quran.index'))
            ->assertOk()
            ->assertSee("Tadarus Al-Qur'an", false)
            ->assertSee('Tadarus Saya', false)
            ->assertSee('Mushaf (Mulai Baca)', false)
            ->assertSee('Ranking &amp; Piagam', false);
        $this->actingAs($user)->get(route('quran.show', 1))->assertOk()->assertSee('Sesi Tadarus Terverifikasi', false);
        $this->actingAs($user)->get(route('quran.tadarus.index'))->assertOk();
    }

    // Pastikan Kepala Sekolah melihat kartu dashboard & menu Lap. Tadarus, sedangkan TU tidak melihat Laporan Pimpinan
    $this->actingAs($kepsek)->get(route('dashboard'))->assertOk()->assertSee('Tadarus Sekolah', false)->assertSee('Lap. Tadarus', false);
    $this->actingAs($kepsek)->get(route('quran.tadarus.index'))->assertOk()->assertSee('Tadarus &amp; Kendali Program Pimpinan', false)->assertSee('Laporan Pimpinan', false);
    $this->actingAs($siswa)->get(route('quran.tadarus.index'))->assertOk()->assertSee('Tadarus Harian Siswa SMAN 1 Lengkong', false);
    $this->actingAs($guru)->get(route('quran.tadarus.index'))->assertOk()->assertSee('Tadarus Harian Dewan Guru', false)->assertDontSee('Laporan Pimpinan', false);
    $this->actingAs($tu)->get(route('quran.tadarus.index'))->assertOk()->assertSee('Tadarus Harian Staf Tata Usaha', false)->assertDontSee('Laporan Pimpinan', false);
});

test('sesi tadarus dengan durasi baca wajar, scroll layar penuh, dan uji ayat benar menghasilkan status Terverifikasi Sistem', function () {
    $class = SchoolClass::create(['name' => 'XI Merdeka 2', 'grade' => 'XI', 'academic_year' => '2026/2027', 'is_active' => true]);
    $siswa = User::factory()->create(['name' => 'Ahmad Siswa', 'role' => 'siswa', 'roles' => ['siswa'], 'is_active' => true]);
    Student::create([
        'user_id' => $siswa->id,
        'nis' => '2526002',
        'nisn' => '0099001102',
        'name' => 'Ahmad Siswa',
        'gender' => 'L',
        'class_id' => $class->id,
        'current_class_level' => 'XI',
        'current_rombel' => 'XI Merdeka 2',
        'is_active' => true,
    ]);

    // 1. Mulai sesi Surah Al-Fatihah (7 ayat)
    $startRes = $this->actingAs($siswa)
        ->postJson(route('quran.tadarus.start'), ['surah_number' => 1, 'ayah_start' => 1])
        ->assertOk();

    $logId = $startRes->json('log.id');
    expect($logId)->not->toBeNull();

    // 2. Simulasi pembacaan nyata selama 42 detik + heartbeat
    Carbon::setTestNow(Carbon::now('Asia/Jakarta')->addSeconds(42));

    $this->actingAs($siswa)
        ->postJson(route('quran.tadarus.heartbeat', $logId), [
            'active_delta_seconds' => 42,
            'audio_delta_seconds' => 20,
            'max_scrolled_ayah' => 7,
        ])
        ->assertOk();

    // 3. Ambil challenge checkpoint terenkripsi/HMAC
    $cpRes = $this->actingAs($siswa)
        ->getJson(route('quran.tadarus.checkpoint', ['log' => $logId, 'ayah_start' => 1, 'ayah_end' => 7]))
        ->assertOk();

    $challenge = $cpRes->json('challenge');
    $checkpointAyah = (int) $challenge['checkpoint_ayah'];
    $expectedTranslation = collect(Cache::get('quran_surah_detail_v5_1')['verses'])
        ->firstWhere('number', $checkpointAyah)['translation'];

    $matchingOption = collect($challenge['options'])->first(
        fn (array $opt): bool => str_contains($expectedTranslation, rtrim($opt['label'], '.'))
            || str_contains($opt['label'], mb_substr($expectedTranslation, 0, 25))
    );
    expect($matchingOption)->not->toBeNull();

    // 4. Submit penyelesaian sesi dengan jawaban checkpoint benar
    $completeRes = $this->actingAs($siswa)
        ->postJson(route('quran.tadarus.complete', $logId), [
            'ayah_start' => 1,
            'ayah_end' => 7,
            'active_seconds' => 42,
            'audio_seconds' => 20,
            'max_scrolled_ayah' => 7,
            'checkpoint_token' => $challenge['token'],
            'selected_option_key' => $matchingOption['key'],
            'reflection_note' => 'Memohon petunjuk jalan yang lurus setiap hari.',
        ])
        ->assertOk();

    expect($completeRes->json('log.verification_status'))->toBe('verified');
    expect($completeRes->json('log.checkpoint_passed'))->toBeTrue();
    expect($completeRes->json('log.validity_score'))->toBe(100);
});

test('manipulasi timer atau bacaan terlalu cepat otomatis ditandai Indikasi Anomali / Perlu Tinjauan dan tidak dihitung sah', function () {
    $guru = User::factory()->create(['name' => 'Guru Uji', 'role' => 'guru', 'roles' => ['guru'], 'is_active' => true]);

    $startRes = $this->actingAs($guru)
        ->postJson(route('quran.tadarus.start'), ['surah_number' => 2, 'ayah_start' => 1])
        ->assertOk();
    $logId = $startRes->json('log.id');

    // Hanya berselang 2 detik di server, tetapi payload mencoba memalsukan active_seconds = 500
    Carbon::setTestNow(Carbon::now('Asia/Jakarta')->addSeconds(2));

    $cpRes = $this->actingAs($guru)
        ->getJson(route('quran.tadarus.checkpoint', ['log' => $logId, 'ayah_start' => 1, 'ayah_end' => 20]))
        ->assertOk();

    $challenge = $cpRes->json('challenge');

    $completeRes = $this->actingAs($guru)
        ->postJson(route('quran.tadarus.complete', $logId), [
            'ayah_start' => 1,
            'ayah_end' => 20,
            'active_seconds' => 500, // Manipulasi JS
            'audio_seconds' => 0,
            'max_scrolled_ayah' => 2,
            'checkpoint_token' => $challenge['token'],
            'selected_option_key' => 'invalid-option-key',
        ])
        ->assertOk();

    expect($completeRes->json('log.verification_status'))->toBe('flagged');
    expect($completeRes->json('log.active_seconds'))->toBeLessThanOrEqual(7);
    expect($completeRes->json('log.flag_reason'))->toContain('Durasi baca terlalu cepat');

    // User lain tidak boleh mengirim heartbeat untuk sesi guru tersebut
    $other = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa']]);
    $this->actingAs($other)
        ->postJson(route('quran.tadarus.heartbeat', $logId), ['active_delta_seconds' => 10])
        ->assertForbidden();
});

test('catat mushaf cetak, otorisasi laporan pimpinan, daftar belum tadarus, audit manual, dan cetak A4 berjalan sesuai RBAC', function () {
    $class = SchoolClass::create(['name' => 'XII IPA 1', 'grade' => 'XII', 'academic_year' => '2026/2027', 'is_active' => true]);

    $kepsek = User::factory()->create(['name' => 'Pian Sopian, S.Pd.', 'role' => 'kepala_sekolah', 'roles' => ['kepala_sekolah'], 'is_active' => true]);
    $tu = User::factory()->create(['name' => 'Budi Staf TU', 'role' => 'tu', 'roles' => ['tu'], 'is_active' => true]);
    $guruBelumBaca = User::factory()->create(['name' => 'Guru Belum Tadarus', 'role' => 'guru', 'roles' => ['guru'], 'is_active' => true]);
    Teacher::create([
        'user_id' => $guruBelumBaca->id,
        'nip' => '999985010120100199',
        'name' => 'Guru Belum Tadarus',
        'employment_type' => 'Guru',
        'is_active' => true,
    ]);

    $siswa = User::factory()->create(['name' => 'Siti Siswa', 'role' => 'siswa', 'roles' => ['siswa'], 'is_active' => true]);
    Student::create([
        'user_id' => $siswa->id,
        'nis' => '2526003',
        'nisn' => '0099001103',
        'name' => 'Siti Siswa',
        'gender' => 'P',
        'class_id' => $class->id,
        'current_class_level' => 'XII',
        'current_rombel' => 'XII IPA 1',
        'is_active' => true,
    ]);

    // 1. Staf TU mencatat Mushaf Cetak -> status pending_manual
    $this->actingAs($tu)
        ->post(route('quran.tadarus.manual.store'), [
            'surah_number' => 36,
            'ayah_start' => 1,
            'ayah_end' => 30,
            'duration_minutes' => 12,
            'witness_name' => 'Kepala Tata Usaha',
            'reflection_note' => 'Tadarus pagi di ruang TU.',
            'reading_date' => '2026-12-03',
        ])
        ->assertRedirect(route('quran.tadarus.index'));

    $manualLog = QuranTadarusLog::where('user_id', $tu->id)->first();
    expect($manualLog)->not->toBeNull();
    expect($manualLog->participant_group)->toBe('tu');
    expect($manualLog->reading_mode)->toBe('mushaf_cetak');
    expect($manualLog->verification_status)->toBe('pending_manual');

    // 2. Siswa dan Staf TU DILARANG mengakses laporan pimpinan maupun melakukan audit
    $this->actingAs($siswa)->get(route('quran.tadarus.report'))->assertForbidden();
    $this->actingAs($tu)->get(route('quran.tadarus.report_print'))->assertForbidden();
    $this->actingAs($siswa)->patch(route('quran.tadarus.review', $manualLog), ['decision' => 'approve'])->assertForbidden();

    // 3. Kepala Sekolah membuka laporan: melihat daftar Belum Tadarus & catatan pending TU
    $this->actingAs($kepsek)
        ->get(route('quran.tadarus.report', ['period' => 'daily', 'date' => '2026-12-03']))
        ->assertOk()
        ->assertSee('Guru Belum Tadarus')
        ->assertSee('Budi Staf TU')
        ->assertSee('Yasin');

    // 4. Kepala Sekolah menyetujui laporan Mushaf Cetak Staf TU
    $this->actingAs($kepsek)
        ->patch(route('quran.tadarus.review', $manualLog), [
            'decision' => 'approve',
            'review_note' => 'Terkonfirmasi hadir tadarus pagi.',
        ])
        ->assertRedirect();

    $manualLog->refresh();
    expect($manualLog->verification_status)->toBe('approved');
    expect($manualLog->reviewed_by)->toBe($kepsek->id);
    expect(AuditLog::where('action', 'TADARUS_AUDIT')->where('auditable_id', $manualLog->id)->exists())->toBeTrue();

    // 5. Halaman cetak A4 resmi memuat rekapitulasi & tanda tangan kepala sekolah
    $this->actingAs($kepsek)
        ->get(route('quran.tadarus.report_print', ['period' => 'daily', 'date' => '2026-12-03']))
        ->assertOk()
        ->assertSee('LAPORAN REKAPITULASI & VERIFIKASI TADARUS', false)
        ->assertSee('Pian Sopian', false);
});

test('wali kelas hanya dapat mengaudit siswa kelas binaannya dan tidak boleh mengaudit guru atau kelas lain', function () {
    $classA = SchoolClass::create(['name' => 'X Merdeka 10', 'grade' => 'X', 'academic_year' => '2026/2027', 'is_active' => true]);
    $classB = SchoolClass::create(['name' => 'X Merdeka 11', 'grade' => 'X', 'academic_year' => '2026/2027', 'is_active' => true]);

    $waliUser = User::factory()->create(['name' => 'Wali Kelas A', 'role' => 'wali_kelas', 'roles' => ['wali_kelas'], 'is_active' => true]);
    $waliTeacher = Teacher::create([
        'user_id' => $waliUser->id,
        'nip' => '999986010120100188',
        'name' => 'Wali Kelas A',
        'employment_type' => 'Guru',
        'is_active' => true,
    ]);
    $classA->update(['homeroom_teacher_id' => $waliTeacher->id]);

    $siswaA = User::factory()->create(['name' => 'Siswa Kelas A', 'role' => 'siswa', 'roles' => ['siswa'], 'is_active' => true]);
    Student::create([
        'user_id' => $siswaA->id,
        'nis' => '2526991',
        'nisn' => '0099991101',
        'name' => 'Siswa Kelas A',
        'gender' => 'L',
        'class_id' => $classA->id,
        'current_class_level' => 'X',
        'current_rombel' => 'X Merdeka 10',
        'is_active' => true,
    ]);

    $siswaB = User::factory()->create(['name' => 'Siswa Kelas B', 'role' => 'siswa', 'roles' => ['siswa'], 'is_active' => true]);
    Student::create([
        'user_id' => $siswaB->id,
        'nis' => '2526992',
        'nisn' => '0099991102',
        'name' => 'Siswa Kelas B',
        'gender' => 'P',
        'class_id' => $classB->id,
        'current_class_level' => 'X',
        'current_rombel' => 'X Merdeka 11',
        'is_active' => true,
    ]);

    $logA = QuranTadarusLog::create([
        'user_id' => $siswaA->id,
        'participant_group' => 'siswa',
        'school_class_id' => $classA->id,
        'surah_number' => 112,
        'surah_name' => 'Al-Ikhlas',
        'juz_number' => 30,
        'ayah_start' => 1,
        'ayah_end' => 4,
        'total_ayahs' => 4,
        'reading_mode' => 'mushaf_cetak',
        'started_at' => now()->subMinutes(5),
        'completed_at' => now(),
        'reading_date' => '2026-12-03',
        'active_seconds' => 120,
        'min_expected_seconds' => 16,
        'validity_score' => 65,
        'verification_status' => 'pending_manual',
    ]);

    $logB = QuranTadarusLog::create([
        'user_id' => $siswaB->id,
        'participant_group' => 'siswa',
        'school_class_id' => $classB->id,
        'surah_number' => 112,
        'surah_name' => 'Al-Ikhlas',
        'juz_number' => 30,
        'ayah_start' => 1,
        'ayah_end' => 4,
        'total_ayahs' => 4,
        'reading_mode' => 'mushaf_cetak',
        'started_at' => now()->subMinutes(5),
        'completed_at' => now(),
        'reading_date' => '2026-12-03',
        'active_seconds' => 120,
        'min_expected_seconds' => 16,
        'validity_score' => 65,
        'verification_status' => 'pending_manual',
    ]);

    $this->actingAs($waliUser)
        ->get(route('quran.tadarus.report', ['period' => 'daily', 'date' => '2026-12-03']))
        ->assertOk()
        ->assertSee('Siswa Kelas A')
        ->assertDontSee('Siswa Kelas B');

    $this->actingAs($waliUser)
        ->patch(route('quran.tadarus.review', $logA), ['decision' => 'approve'])
        ->assertRedirect();

    expect($logA->fresh()->verification_status)->toBe('approved');

    $this->actingAs($waliUser)
        ->patch(route('quran.tadarus.review', $logB), ['decision' => 'approve'])
        ->assertForbidden();
});

test('ranking mingguan dan bulanan menghitung ayat terverifikasi terbanyak untuk siswa, guru, dan TU serta dapat mencetak piagam', function () {
    $class = SchoolClass::create(['name' => 'XI MIPA 1', 'grade' => 'XI', 'academic_year' => '2026/2027']);

    $kepsek = User::factory()->create(['name' => 'Kepala Sekolah Pengesah', 'role' => 'kepala_sekolah', 'roles' => ['kepala_sekolah'], 'is_active' => true]);

    $siswa1 = User::factory()->create(['name' => 'Siswa Juara Satu', 'role' => 'siswa', 'roles' => ['siswa'], 'is_active' => true]);
    Student::create([
        'user_id' => $siswa1->id,
        'nis' => '2526771',
        'nisn' => '0097771101',
        'name' => 'Siswa Juara Satu',
        'gender' => 'L',
        'class_id' => $class->id,
        'current_class_level' => 'XI',
        'current_rombel' => 'XI MIPA 1',
        'is_active' => true,
    ]);

    $siswaCurang = User::factory()->create(['name' => 'Siswa Anomali Curang', 'role' => 'siswa', 'roles' => ['siswa'], 'is_active' => true]);
    Student::create([
        'user_id' => $siswaCurang->id,
        'nis' => '2526772',
        'nisn' => '0097771102',
        'name' => 'Siswa Anomali Curang',
        'gender' => 'P',
        'class_id' => $class->id,
        'current_class_level' => 'XI',
        'current_rombel' => 'XI MIPA 1',
        'is_active' => true,
    ]);

    $guru1 = User::factory()->create(['name' => 'Guru Juara Tadarus', 'role' => 'guru', 'roles' => ['guru'], 'is_active' => true]);
    $tu1 = User::factory()->create(['name' => 'Staf TU Juara Tadarus', 'role' => 'tu', 'roles' => ['tu'], 'is_active' => true]);

    // Siswa Juara: 83 ayat terverifikasi
    QuranTadarusLog::create([
        'user_id' => $siswa1->id,
        'participant_group' => 'siswa',
        'school_class_id' => $class->id,
        'surah_number' => 36,
        'surah_name' => 'Yasin',
        'juz_number' => 22,
        'ayah_start' => 1,
        'ayah_end' => 83,
        'total_ayahs' => 83,
        'reading_mode' => 'mushaf_digital',
        'started_at' => now()->subMinutes(15),
        'completed_at' => now(),
        'reading_date' => '2026-12-03',
        'active_seconds' => 600,
        'min_expected_seconds' => 332,
        'validity_score' => 98,
        'verification_status' => 'verified',
    ]);

    // Siswa Anomali: 286 ayat tapi status flagged -> TIDAK boleh masuk ranking!
    QuranTadarusLog::create([
        'user_id' => $siswaCurang->id,
        'participant_group' => 'siswa',
        'school_class_id' => $class->id,
        'surah_number' => 2,
        'surah_name' => 'Al-Baqarah',
        'juz_number' => 1,
        'ayah_start' => 1,
        'ayah_end' => 286,
        'total_ayahs' => 286,
        'reading_mode' => 'mushaf_digital',
        'started_at' => now()->subSeconds(10),
        'completed_at' => now(),
        'reading_date' => '2026-12-03',
        'active_seconds' => 5,
        'min_expected_seconds' => 1144,
        'validity_score' => 10,
        'verification_status' => 'flagged',
    ]);

    // Guru Juara: 50 ayat approved
    QuranTadarusLog::create([
        'user_id' => $guru1->id,
        'participant_group' => 'guru',
        'surah_number' => 56,
        'surah_name' => "Al-Waqi'ah",
        'juz_number' => 27,
        'ayah_start' => 1,
        'ayah_end' => 50,
        'total_ayahs' => 50,
        'reading_mode' => 'mushaf_digital',
        'started_at' => now()->subMinutes(10),
        'completed_at' => now(),
        'reading_date' => '2026-12-02',
        'active_seconds' => 420,
        'min_expected_seconds' => 200,
        'validity_score' => 95,
        'verification_status' => 'approved',
    ]);

    // Staf TU Juara: 30 ayat verified
    QuranTadarusLog::create([
        'user_id' => $tu1->id,
        'participant_group' => 'tu',
        'surah_number' => 67,
        'surah_name' => 'Al-Mulk',
        'juz_number' => 29,
        'ayah_start' => 1,
        'ayah_end' => 30,
        'total_ayahs' => 30,
        'reading_mode' => 'mushaf_digital',
        'started_at' => now()->subMinutes(8),
        'completed_at' => now(),
        'reading_date' => '2026-12-01',
        'active_seconds' => 300,
        'min_expected_seconds' => 120,
        'validity_score' => 96,
        'verification_status' => 'verified',
    ]);

    // Halaman Ranking Mingguan menampilkan Siswa, Guru, TU dan mengabaikan log anomali
    $this->actingAs($siswa1)
        ->get(route('quran.tadarus.ranking', ['period' => 'weekly', 'date' => '2026-12-03']))
        ->assertOk()
        ->assertSee('Siswa Juara Satu', false)
        ->assertSee('Guru Juara Tadarus', false)
        ->assertSee('Staf TU Juara Tadarus', false)
        ->assertSee('83 ayat', false)
        ->assertDontSee('Siswa Anomali Curang', false);

    // Halaman Ranking Bulanan juga berfungsi
    $this->actingAs($guru1)
        ->get(route('quran.tadarus.ranking', ['period' => 'monthly', 'date' => '2026-12-03']))
        ->assertOk()
        ->assertSee('Siswa Juara Satu', false)
        ->assertSee('Guru Juara Tadarus', false);

    // Kepala Sekolah dapat mencetak piagam pemenang Siswa, Guru, maupun TU (tanpa kop dinas & hanya ditandatangani Kepala Sekolah)
    $this->actingAs($kepsek)
        ->get(route('quran.tadarus.certificate', ['user' => $tu1->id, 'period' => 'monthly', 'date' => '2026-12-03', 'category' => 'tu']))
        ->assertOk()
        ->assertSee('PIAGAM PENGHARGAAN', false)
        ->assertSee('Staf TU Juara Tadarus', false)
        ->assertSee('30 Ayat', false)
        ->assertSee('Pian Sopian', false)
        ->assertDontSee('Koordinator Program Keagamaan', false)
        ->assertDontSee('PEMERINTAH PROVINSI', false)
        ->assertDontSee('DINAS PENDIDIKAN', false);

    // Pemenang (Top 3) dapat mencetak piagam miliknya sendiri, namun user lain bukan pimpinan ditolak (403)
    $this->actingAs($siswa1)
        ->get(route('quran.tadarus.certificate', ['user' => $siswa1->id, 'period' => 'weekly', 'date' => '2026-12-03', 'category' => 'siswa']))
        ->assertOk()
        ->assertSee('83 Ayat', false);

    $this->actingAs($siswaCurang)
        ->get(route('quran.tadarus.certificate', ['user' => $siswa1->id, 'period' => 'weekly', 'date' => '2026-12-03', 'category' => 'siswa']))
        ->assertForbidden();
});

test('tampilan tadarus menyesuaikan active_role saat beralih peran dan kepala tata usaha hanya memantau unit TU', function () {
    $class = SchoolClass::create(['name' => 'X Merdeka 20', 'grade' => 'X', 'academic_year' => '2026/2027']);

    $multiRoleUser = User::factory()->create([
        'name' => 'Pak Multi Peran',
        'role' => 'wakasek_kesiswaan',
        'roles' => ['wakasek_kesiswaan', 'wali_kelas', 'guru'],
        'is_active' => true,
    ]);
    $multiTeacher = Teacher::create([
        'user_id' => $multiRoleUser->id,
        'nip' => '999988010120100177',
        'name' => 'Pak Multi Peran',
        'employment_type' => 'Guru',
        'is_active' => true,
    ]);
    $class->update(['homeroom_teacher_id' => $multiTeacher->id]);

    // Mode 1: Sebagai Wakasek Kesiswaan -> Kendali Pimpinan
    $this->actingAs($multiRoleUser)
        ->withSession(['active_role' => 'wakasek_kesiswaan'])
        ->get(route('quran.tadarus.index'))
        ->assertOk()
        ->assertSee('Tadarus &amp; Kendali Program Pimpinan', false)
        ->assertSee('Laporan Pimpinan', false);

    // Mode 2: Beralih ke Wali Kelas -> Pembinaan Kelas X Merdeka 20
    $this->actingAs($multiRoleUser)
        ->withSession(['active_role' => 'wali_kelas'])
        ->get(route('quran.tadarus.index'))
        ->assertOk()
        ->assertSee('Tadarus &amp; Pembinaan Kelas X Merdeka 20', false)
        ->assertSee('Audit Kelas Binaan', false);

    // Mode 3: Beralih ke Guru Mapel -> Tampilan Guru biasa tanpa akses Laporan Pimpinan
    $this->actingAs($multiRoleUser)
        ->withSession(['active_role' => 'guru'])
        ->get(route('quran.tadarus.index'))
        ->assertOk()
        ->assertSee('Tadarus Harian Dewan Guru', false)
        ->assertDontSee('Laporan Pimpinan', false);

    // Kepala Administrasi (KTU) memantau Staf TU, namun validasi Guru dan TU khusus oleh Kepala Sekolah
    $ktu = User::factory()->create(['name' => 'Bu Kasubag TU', 'role' => 'kepala_administrasi', 'roles' => ['kepala_administrasi'], 'is_active' => true]);
    $kepsek = User::factory()->create(['name' => 'Kepala Sekolah Resmi', 'role' => 'kepala_sekolah', 'roles' => ['kepala_sekolah'], 'is_active' => true]);
    $stafTu = User::factory()->create(['name' => 'Staf TU Rajin', 'role' => 'tu', 'roles' => ['tu'], 'is_active' => true]);
    $guruLain = User::factory()->create(['name' => 'Guru Lain', 'role' => 'guru', 'roles' => ['guru'], 'is_active' => true]);

    $logTu = QuranTadarusLog::create([
        'user_id' => $stafTu->id,
        'participant_group' => 'tu',
        'surah_number' => 112,
        'surah_name' => 'Al-Ikhlas',
        'juz_number' => 30,
        'ayah_start' => 1,
        'ayah_end' => 4,
        'total_ayahs' => 4,
        'reading_mode' => 'mushaf_cetak',
        'started_at' => now()->subMinutes(5),
        'completed_at' => now(),
        'reading_date' => '2026-12-03',
        'active_seconds' => 120,
        'min_expected_seconds' => 16,
        'validity_score' => 65,
        'verification_status' => 'pending_manual',
    ]);

    $logGuru = QuranTadarusLog::create([
        'user_id' => $guruLain->id,
        'participant_group' => 'guru',
        'surah_number' => 113,
        'surah_name' => 'Al-Falaq',
        'juz_number' => 30,
        'ayah_start' => 1,
        'ayah_end' => 5,
        'total_ayahs' => 5,
        'reading_mode' => 'mushaf_cetak',
        'started_at' => now()->subMinutes(5),
        'completed_at' => now(),
        'reading_date' => '2026-12-03',
        'active_seconds' => 120,
        'min_expected_seconds' => 20,
        'validity_score' => 65,
        'verification_status' => 'pending_manual',
    ]);

    $this->actingAs($ktu)
        ->get(route('quran.tadarus.report', ['period' => 'daily', 'date' => '2026-12-03']))
        ->assertOk()
        ->assertSee('Staf TU Rajin', false)
        ->assertSee('Khusus Validasi Kepala Sekolah', false)
        ->assertDontSee('Guru Lain', false);

    $this->actingAs($ktu)->patch(route('quran.tadarus.review', $logTu), ['decision' => 'approve'])->assertForbidden();
    expect($logTu->fresh()->verification_status)->toBe('pending_manual');

    $this->actingAs($ktu)->patch(route('quran.tadarus.review', $logGuru), ['decision' => 'approve'])->assertForbidden();

    // Kepala Sekolah dapat memvalidasi baik Staf TU maupun Dewan Guru
    $this->actingAs($kepsek)->patch(route('quran.tadarus.review', $logTu), ['decision' => 'approve'])->assertRedirect();
    expect($logTu->fresh()->verification_status)->toBe('approved');

    $this->actingAs($kepsek)->patch(route('quran.tadarus.review', $logGuru), ['decision' => 'approve'])->assertRedirect();
    expect($logGuru->fresh()->verification_status)->toBe('approved');
});

test('rekap kepatuhan tadarus memisahkan wakil kepala sekolah ke guru dan mengecualikan satpam, super admin serta pengawas dari jumlah unsur nyata', function () {
    // Hapus akun dummy bawaan SchoolMasterSeeder (Pest.php) agar sisa data mencerminkan 40 PTK resmi migrasi SMAN 1 Lengkong
    User::whereIn('email', ['kepsek@sma1le.sch.id', 'guru@sma1le.sch.id', 'walikelas@sma1le.sch.id', 'bk@sma1le.sch.id'])->delete();
    Teacher::whereIn('nip', ['196803151994031004', '197804122005011003', '198205152008012004', '197503102002122002'])->delete();

    $kepsekReal = User::where('nip', '198009132008011005')->firstOrFail();

    // 1. Verifikasi komposisi nyata PTK SMAN 1 Lengkong (1 Kepsek, 27 Guru termasuk seluruh Wakasek, 9 Staf TU = 37 PTK; 3 Satpam, Orang Tua, Admin & Super Admin dikecualikan)
    $service = app(QuranTadarusService::class);
    $realReport = $service->getLeadershipReport($kepsekReal, ['period' => 'daily', 'date' => '2026-12-03']);
    $realBreakdown = $realReport['group_breakdown'];

    expect($realBreakdown['kepala_sekolah']['total_members'])->toBe(1);
    expect($realBreakdown['guru']['total_members'])->toBe(27);
    expect($realBreakdown['tu']['total_members'])->toBe(9);
    $initialStudentCount = $realBreakdown['siswa']['total_members'];
    expect($initialStudentCount)->toBe(Student::where('is_active', true)->count());

    // 2. Pastikan tambahan Wakil Kepala Sekolah masuk Dewan Guru (bukan Kepsek), sedangkan Satpam/Admin/Pengawas tidak menambah populasi
    $class = SchoolClass::create(['name' => 'X Merdeka 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'is_active' => true]);
    $siswa = User::factory()->create(['name' => 'Siswa Aktif', 'role' => 'siswa', 'roles' => ['siswa'], 'is_active' => true]);
    Student::create([
        'user_id' => $siswa->id,
        'nis' => '2627901',
        'nisn' => '0099900011',
        'name' => 'Siswa Aktif',
        'gender' => 'L',
        'class_id' => $class->id,
        'is_active' => true,
    ]);

    $wakasekExtra = User::factory()->create(['name' => 'Uji Wakasek Tambahan', 'nip' => '997911162008012099', 'role' => 'wakasek_kesiswaan', 'roles' => ['wakasek_kesiswaan', 'guru'], 'is_active' => true]);
    Teacher::create([
        'user_id' => $wakasekExtra->id,
        'nip' => '997911162008012099',
        'name' => 'Uji Wakasek Tambahan',
        'position' => 'Wakil Kepala Sekolah Bidang Kesiswaan',
        'employment_type' => 'Guru',
        'is_active' => true,
    ]);

    $satpamExtra = User::factory()->create(['name' => 'Uji Satpam', 'nip' => '99202265099', 'role' => 'satpam', 'roles' => ['satpam'], 'is_active' => true]);
    Teacher::create([
        'user_id' => $satpamExtra->id,
        'nip' => '99202265099',
        'name' => 'Uji Satpam',
        'position' => 'Petugas Keamanan Gerbang Utama (Satpam)',
        'employment_type' => 'Tenaga Keamanan',
        'is_active' => true,
    ]);
    Employee::create([
        'user_id' => $satpamExtra->id,
        'nip' => '99202265099',
        'name' => 'Uji Satpam',
        'gender' => 'L',
        'employment_type' => 'Tenaga Keamanan',
        'is_active' => true,
    ]);

    User::factory()->create(['name' => 'Admin Sistem Tambahan', 'role' => 'admin', 'roles' => ['admin'], 'is_active' => true]);
    User::factory()->create(['name' => 'Pengawas Pembina Tambahan', 'role' => 'pengawas_pembina', 'roles' => ['pengawas_pembina'], 'is_active' => true]);

    expect(QuranTadarusLog::resolveParticipantGroup($kepsekReal, false))->toBe(QuranTadarusLog::GROUP_KEPALA_SEKOLAH);
    expect(QuranTadarusLog::resolveParticipantGroup($wakasekExtra, false))->toBe(QuranTadarusLog::GROUP_GURU);
    expect(QuranTadarusLog::resolveParticipantGroup($satpamExtra, false))->toBe(QuranTadarusLog::GROUP_SATPAM);

    $updatedReport = $service->getLeadershipReport($kepsekReal, ['period' => 'daily', 'date' => '2026-12-03']);
    $updatedBreakdown = $updatedReport['group_breakdown'];

    expect($updatedBreakdown['kepala_sekolah']['total_members'])->toBe(1);
    expect($updatedBreakdown['guru']['total_members'])->toBe(28);
    expect($updatedBreakdown['tu']['total_members'])->toBe(9);
    expect($updatedBreakdown['siswa']['total_members'])->toBe($initialStudentCount + 1);
    expect($updatedReport['summary']['total_members'])->toBe(38 + $initialStudentCount + 1);
});

test('validasi tadarus siswa vs guru dan tu sesuai kewenangan peran (wali kelas hanya binaan, koordinator dan 4 wakasek seluruh siswa, kepala sekolah untuk guru dan tu)', function () {
    $classA = SchoolClass::create(['name' => 'XI IPA Alpha', 'grade' => 'XI', 'academic_year' => '2026/2027', 'is_active' => true]);
    $classB = SchoolClass::create(['name' => 'XI IPA Beta', 'grade' => 'XI', 'academic_year' => '2026/2027', 'is_active' => true]);

    $waliKelas = User::factory()->create([
        'name' => 'Wali Kelas Alpha',
        'role' => 'wali_kelas',
        'roles' => ['wali_kelas'],
        'is_active' => true,
    ]);
    $teacherAlpha = Teacher::create([
        'user_id' => $waliKelas->id,
        'nip' => '198901012019011001',
        'name' => 'Wali Kelas Alpha',
        'position' => 'Guru & Wali Kelas',
        'homeroom_class_id' => $classA->id,
        'is_active' => true,
    ]);
    $classA->update(['homeroom_teacher_id' => $teacherAlpha->id]);

    $siswaA = User::factory()->create(['name' => 'Siswa Binaan Alpha', 'role' => 'siswa', 'roles' => ['siswa'], 'is_active' => true]);
    Student::create([
        'user_id' => $siswaA->id,
        'nis' => '2627881',
        'nisn' => '0088110001',
        'name' => 'Siswa Binaan Alpha',
        'gender' => 'L',
        'class_id' => $classA->id,
        'is_active' => true,
    ]);

    $siswaB = User::factory()->create(['name' => 'Siswa Kelas Beta', 'role' => 'siswa', 'roles' => ['siswa'], 'is_active' => true]);
    Student::create([
        'user_id' => $siswaB->id,
        'nis' => '2627882',
        'nisn' => '0088110002',
        'name' => 'Siswa Kelas Beta',
        'gender' => 'P',
        'class_id' => $classB->id,
        'is_active' => true,
    ]);

    $guru = User::factory()->create(['name' => 'Dewan Guru Audit', 'role' => 'guru', 'roles' => ['guru'], 'is_active' => true]);
    $tu = User::factory()->create(['name' => 'Staf TU Audit', 'role' => 'tu', 'roles' => ['tu'], 'is_active' => true]);

    $makeLog = function (User $owner, string $group, ?int $classId = null): QuranTadarusLog {
        return QuranTadarusLog::create([
            'user_id' => $owner->id,
            'participant_group' => $group,
            'school_class_id' => $classId,
            'surah_number' => 112,
            'surah_name' => 'Al-Ikhlas',
            'juz_number' => 30,
            'ayah_start' => 1,
            'ayah_end' => 4,
            'total_ayahs' => 4,
            'reading_mode' => 'mushaf_cetak',
            'started_at' => now()->subMinutes(5),
            'completed_at' => now(),
            'reading_date' => '2026-10-15',
            'active_seconds' => 120,
            'min_expected_seconds' => 16,
            'validity_score' => 70,
            'verification_status' => 'pending_manual',
        ]);
    };

    $logSiswaA = $makeLog($siswaA, QuranTadarusLog::GROUP_SISWA, $classA->id);
    $logSiswaB = $makeLog($siswaB, QuranTadarusLog::GROUP_SISWA, $classB->id);
    $logGuru = $makeLog($guru, QuranTadarusLog::GROUP_GURU);
    $logTu = $makeLog($tu, QuranTadarusLog::GROUP_TU);

    // 1. Wali Kelas hanya berhak memvalidasi siswa binaannya (Class A), ditolak untuk kelas lain, Guru, dan TU
    $this->actingAs($waliKelas)->patch(route('quran.tadarus.review', $logSiswaA), ['decision' => 'approve'])->assertRedirect();
    expect($logSiswaA->fresh()->verification_status)->toBe('approved');
    $this->actingAs($waliKelas)->patch(route('quran.tadarus.review', $logSiswaB), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs($waliKelas)->patch(route('quran.tadarus.review', $logGuru), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs($waliKelas)->patch(route('quran.tadarus.review', $logTu), ['decision' => 'approve'])->assertForbidden();

    // 2. Koordinator Keagamaan + 4 Wakasek berhak memvalidasi seluruh siswa secara keseluruhan, tetapi DITOLAK untuk Guru dan TU
    foreach (['koordinator_keagamaan', 'wakasek_kurikulum', 'wakasek_humas', 'wakasek_sarpras', 'wakasek_kesiswaan'] as $roleSlug) {
        $auditor = User::factory()->create(['role' => $roleSlug, 'roles' => [$roleSlug], 'is_active' => true]);

        $freshSiswaB = $makeLog($siswaB, QuranTadarusLog::GROUP_SISWA, $classB->id);
        $this->actingAs($auditor)->patch(route('quran.tadarus.review', $freshSiswaB), ['decision' => 'approve'])->assertRedirect();
        expect($freshSiswaB->fresh()->verification_status)->toBe('approved');

        $this->actingAs($auditor)->patch(route('quran.tadarus.review', $logGuru), ['decision' => 'approve'])->assertForbidden();
        $this->actingAs($auditor)->patch(route('quran.tadarus.review', $logTu), ['decision' => 'approve'])->assertForbidden();

        // Di halaman laporan, Guru & TU tidak menampilkan tombol validasi untuk role ini melainkan badge Khusus Validasi Kepala Sekolah
        $this->actingAs($auditor)
            ->get(route('quran.tadarus.report', ['period' => 'daily', 'date' => '2026-10-15', 'group' => 'guru']))
            ->assertOk()
            ->assertSee('Dewan Guru Audit', false)
            ->assertSee('Khusus Validasi Kepala Sekolah', false);
    }

    // 3. Kepala Sekolah berhak memvalidasi Guru & TU (serta Siswa)
    $kepalaSekolah = User::factory()->create(['role' => 'kepala_sekolah', 'roles' => ['kepala_sekolah'], 'is_active' => true]);
    $this->actingAs($kepalaSekolah)->patch(route('quran.tadarus.review', $logGuru), ['decision' => 'approve'])->assertRedirect();
    expect($logGuru->fresh()->verification_status)->toBe('approved');

    $this->actingAs($kepalaSekolah)->patch(route('quran.tadarus.review', $logTu), ['decision' => 'approve'])->assertRedirect();
    expect($logTu->fresh()->verification_status)->toBe('approved');
});

test('ranking dan piagam penghargaan tadarus mendukung rentang tanggal berbeda untuk siswa, guru, dan tu', function () {
    $kepsek = User::factory()->create(['role' => 'kepala_sekolah', 'roles' => ['kepala_sekolah'], 'is_active' => true]);
    $class = SchoolClass::create(['name' => 'XII IPA Utama', 'grade' => 'XII', 'academic_year' => '2026/2027', 'is_active' => true]);

    $siswa1 = User::factory()->create(['name' => 'Siswa Juara Rentang Awal', 'role' => 'siswa', 'roles' => ['siswa'], 'is_active' => true]);
    Student::create(['user_id' => $siswa1->id, 'nis' => '2627701', 'nisn' => '0077010001', 'name' => 'Siswa Juara Rentang Awal', 'gender' => 'L', 'class_id' => $class->id, 'is_active' => true]);
    $siswa2 = User::factory()->create(['name' => 'Siswa Juara Rentang Akhir', 'role' => 'siswa', 'roles' => ['siswa'], 'is_active' => true]);
    Student::create(['user_id' => $siswa2->id, 'nis' => '2627702', 'nisn' => '0077010002', 'name' => 'Siswa Juara Rentang Akhir', 'gender' => 'P', 'class_id' => $class->id, 'is_active' => true]);

    $guru1 = User::factory()->create(['name' => 'Guru Juara Rentang Awal', 'role' => 'guru', 'roles' => ['guru'], 'is_active' => true]);
    $guru2 = User::factory()->create(['name' => 'Guru Juara Rentang Akhir', 'role' => 'guru', 'roles' => ['guru'], 'is_active' => true]);

    $tu1 = User::factory()->create(['name' => 'TU Juara Rentang Awal', 'role' => 'tu', 'roles' => ['tu'], 'is_active' => true]);
    $tu2 = User::factory()->create(['name' => 'TU Juara Rentang Akhir', 'role' => 'tu', 'roles' => ['tu'], 'is_active' => true]);

    $recordValid = function (User $user, string $group, int $ayahEnd, string $date, ?int $classId = null): void {
        QuranTadarusLog::create([
            'user_id' => $user->id,
            'participant_group' => $group,
            'school_class_id' => $classId,
            'surah_number' => 2,
            'surah_name' => 'Al-Baqarah',
            'juz_number' => 1,
            'ayah_start' => 1,
            'ayah_end' => $ayahEnd,
            'total_ayahs' => $ayahEnd,
            'reading_mode' => 'digital_quran',
            'started_at' => Carbon::parse($date.' 07:00:00', 'Asia/Jakarta'),
            'completed_at' => Carbon::parse($date.' 07:30:00', 'Asia/Jakarta'),
            'reading_date' => $date,
            'active_seconds' => 1800,
            'min_expected_seconds' => 300,
            'validity_score' => 95,
            'verification_status' => QuranTadarusLog::STATUS_VERIFIED,
        ]);
    };

    // Rentang A (2026-10-01 s.d. 2026-10-10): siswa1, guru1, tu1 unggul
    $recordValid($siswa1, 'siswa', 60, '2026-10-03', $class->id);
    $recordValid($siswa2, 'siswa', 15, '2026-10-03', $class->id);
    $recordValid($guru1, 'guru', 55, '2026-10-04');
    $recordValid($guru2, 'guru', 10, '2026-10-04');
    $recordValid($tu1, 'tu', 45, '2026-10-05');
    $recordValid($tu2, 'tu', 12, '2026-10-05');

    // Rentang B (2026-10-11 s.d. 2026-10-20): siswa2, guru2, tu2 unggul
    $recordValid($siswa1, 'siswa', 20, '2026-10-12', $class->id);
    $recordValid($siswa2, 'siswa', 88, '2026-10-14', $class->id);
    $recordValid($guru1, 'guru', 18, '2026-10-15');
    $recordValid($guru2, 'guru', 77, '2026-10-16');
    $recordValid($tu1, 'tu', 14, '2026-10-17');
    $recordValid($tu2, 'tu', 64, '2026-10-18');

    $service = app(QuranTadarusService::class);
    $rankA = $service->getRankingLeaderboard(['period' => 'custom', 'start_date' => '2026-10-01', 'end_date' => '2026-10-10']);
    $rankB = $service->getRankingLeaderboard(['period' => 'custom', 'start_date' => '2026-10-11', 'end_date' => '2026-10-20']);

    expect($rankA['categories']['siswa']['rows']->first()['user_id'])->toBe($siswa1->id);
    expect($rankA['categories']['guru']['rows']->first()['user_id'])->toBe($guru1->id);
    expect($rankA['categories']['tu']['rows']->first()['user_id'])->toBe($tu1->id);

    expect($rankB['categories']['siswa']['rows']->first()['user_id'])->toBe($siswa2->id);
    expect($rankB['categories']['guru']['rows']->first()['user_id'])->toBe($guru2->id);
    expect($rankB['categories']['tu']['rows']->first()['user_id'])->toBe($tu2->id);

    // Halaman ranking & piagam rentang tanggal B menampilkan juara Rentang B serta redirect auto_winner bekerja
    $this->actingAs($kepsek)
        ->get(route('quran.tadarus.ranking', ['period' => 'custom', 'start_date' => '2026-10-11', 'end_date' => '2026-10-20']))
        ->assertOk()
        ->assertSee('Siswa Juara Rentang Akhir', false)
        ->assertSee('Guru Juara Rentang Akhir', false)
        ->assertSee('TU Juara Rentang Akhir', false);

    $this->actingAs($kepsek)
        ->get(route('quran.tadarus.certificate', [
            'user' => $guru1->id,
            'period' => 'custom',
            'start_date' => '2026-10-11',
            'end_date' => '2026-10-20',
            'category' => 'guru',
            'auto_winner' => 1,
        ]))
        ->assertRedirectContains((string) $guru2->id);

    $this->actingAs($kepsek)
        ->get(route('quran.tadarus.certificate', [
            'user' => $tu2->id,
            'period' => 'custom',
            'start_date' => '2026-10-11',
            'end_date' => '2026-10-20',
            'category' => 'tu',
        ]))
        ->assertOk()
        ->assertSee('PIAGAM PENGHARGAAN', false)
        ->assertSee('TU Juara Rentang Akhir', false)
        ->assertSee('64 Ayat', false)
        ->assertSee('KATEGORI STAF TATA USAHA (TU)', false);
});

test('tampilan handphone menampilkan ikon presensi beserta layanan lengkap untuk wali kelas, piket tu, piket guru, dan guru', function () {
    foreach (['wali_kelas', 'tu_piket', 'guru_piket', 'guru'] as $roleSlug) {
        $user = User::factory()->create([
            'role' => $roleSlug,
            'roles' => [$roleSlug],
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)
            ->withSession(['active_role' => $roleSlug])
            ->followingRedirects()
            ->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('openPresensiModal(event)', false)
            ->assertSee('Akses Cepat', false)
            ->assertSee('Izin Keluar Sekolah', false)
            ->assertSee('Izin Pulang Cepat', false)
            ->assertSee('Presensi Harian', false)
            ->assertSee('Presensi Ekstrakurikuler', false)
            ->assertSee('Presensi Salat Zuhur', false)
            ->assertSee('Presensi Salat Duha', false)
            ->assertSee('Presensi Keputrian', false);
    }
});
