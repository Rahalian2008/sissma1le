<?php

use App\Models\AcademicYear;
use App\Models\CbtExam;
use App\Models\CbtExamQuestion;
use App\Models\CbtRoom;
use App\Models\CbtSession;
use App\Models\SchoolClass;
use App\Models\SchoolIdentity;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->academicYear = AcademicYear::where('is_active', true)->first()
        ?? AcademicYear::create([
            'name' => '2026/2027',
            'semester' => '1',
            'is_active' => true,
            'start_date' => '2026-07-13',
            'end_date' => '2027-06-25',
        ]);

    $this->admin = User::factory()->create(['role' => 'admin', 'roles' => ['admin']]);
    $this->teacherUser = User::factory()->create(['role' => 'guru', 'roles' => ['guru']]);
    $this->teacher = Teacher::create([
        'user_id' => $this->teacherUser->id,
        'nip' => '198501019999011091',
        'name' => 'Drs. Ahmad Pengawas Utama, M.Pd.',
        'gender' => 'L',
        'is_active' => true,
    ]);

    $this->secondProctorUser = User::factory()->create(['role' => 'guru', 'roles' => ['guru']]);
    $this->secondProctor = Teacher::create([
        'user_id' => $this->secondProctorUser->id,
        'nip' => '199103049999032092',
        'name' => 'Siti Nurhaliza, S.Pd.',
        'gender' => 'P',
        'is_active' => true,
    ]);

    $this->class = SchoolClass::create([
        'name' => 'XII MIPA 1',
        'grade' => 'XII',
        'academic_year_id' => $this->academicYear->id,
    ]);

    $this->studentUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa']]);
    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'class_id' => $this->class->id,
        'nis' => '20267701',
        'nisn' => '0077665501',
        'name' => 'Budi Peserta Ruang',
        'gender' => 'L',
        'academic_year_id' => $this->academicYear->id,
        'is_active' => true,
    ]);

    $this->subject = Subject::create([
        'code' => 'FIS-12',
        'name' => 'Fisika',
        'grade' => 'XII',
        'group' => 'MIPA',
        'kkm' => 75,
        'is_active' => true,
    ]);

    $this->exam = CbtExam::create([
        'title' => 'Asesmen Akhir Fisika',
        'exam_code' => 'FIS-KOP-01',
        'exam_type' => 'sumatif_akhir_semester',
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'duration_minutes' => 90,
        'available_rooms' => ['Ruang 01'],
        'status' => 'published',
        'start_time' => now()->subMinute(),
        'end_time' => now()->addHours(2),
        'created_by' => $this->admin->id,
    ]);
    $this->exam->classes()->attach($this->class->id);

    CbtExamQuestion::create([
        'cbt_exam_id' => $this->exam->id,
        'question_number' => 1,
        'question_type' => 'multiple_choice',
        'question_text' => 'Satuan SI dari gaya adalah...',
        'options' => ['A' => 'Newton', 'B' => 'Joule', 'C' => 'Watt', 'D' => 'Pascal'],
        'correct_answer' => 'A',
        'score_weight' => 10,
    ]);

    $this->room = CbtRoom::create([
        'name' => 'Ruang 01',
        'code' => 'R01',
        'location' => 'Gedung A Lt. 1',
        'capacity' => 30,
        'proctor_name' => $this->teacher->name,
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $this->room->students()->attach($this->student->id, ['seat_number' => '01', 'assigned_by' => $this->admin->id]);
});

test('semua dokumen cetak CBT menggunakan gambar kop dan logo sekolah dari master data serta dinamis saat kop teks', function () {
    Storage::fake('public');
    Storage::disk('public')->put('branding/kop_master_test.png', 'fake-png-content');
    Storage::disk('public')->put('branding/logo_master_test.png', 'fake-logo-content');

    $identity = SchoolIdentity::current();
    $identity->update([
        'name' => 'SMA Negeri 1 Uji Kop',
        'province' => 'Provinsi Nusantara',
        'city' => 'Kabupaten Sukabumi',
        'district' => 'Kecamatan Lengkong',
        'address' => 'Jl. Pendidikan No. 99',
        'email' => 'resmi@sman1ujikop.sch.id',
        'header_image_path' => 'branding/kop_master_test.png',
        'logo_path' => 'branding/logo_master_test.png',
    ]);
    SchoolSetting::set('school_branch', 'Cabang Dinas Pendidikan IX');
    SchoolSetting::set('school_kop', 'branding/kop_master_test.png');
    SchoolSetting::set('school_logo', 'branding/logo_master_test.png');

    $printRoutes = [
        route('cbt.documents.kisi_kisi', $this->exam->id),
        route('cbt.documents.kartu_soal', $this->exam->id),
        route('cbt.exams.print_results', $this->exam->id),
        route('cbt.documents.daftar_hadir', $this->exam->id),
        route('cbt.documents.berita_acara', $this->exam->id),
        route('cbt.rooms.daftar_hadir', ['room_id' => $this->room->id]),
        route('cbt.rooms.berita_acara', ['room_id' => $this->room->id]),
    ];

    foreach ($printRoutes as $url) {
        $html = $this->actingAs($this->admin)->get($url)->assertOk()->getContent();
        expect($html)->toContain('kop_master_test.png')
            ->and($html)->toContain('header-kop-banner')
            ->and($html)->not->toContain('Surel: sman1lengkong@gmail.com');
    }

    // Jika gambar kop dihapus, <x-print-kop> merender kop teks dinamis + logo master data
    $identity->update(['header_image_path' => null]);
    SchoolSetting::whereIn('key', ['school_kop', 'kop_surat_image', 'kop_image'])->delete();

    $fallbackHtml = $this->actingAs($this->admin)
        ->get(route('cbt.rooms.berita_acara', ['room_id' => $this->room->id]))
        ->assertOk()
        ->getContent();

    expect($fallbackHtml)->toContain('logo_master_test.png')
        ->and($fallbackHtml)->toContain('PROVINSI NUSANTARA')
        ->and($fallbackHtml)->toContain('CABANG DINAS PENDIDIKAN IX')
        ->and($fallbackHtml)->toContain('SMA NEGERI 1 UJI KOP');
});

test('cetak berita acara dan daftar hadir per ruang maupun ujian menyediakan pilihan nama pengawas guru beserta NIP dan input manual', function () {
    // 1. Halaman Ruang menyediakan dropdown pilihan pengawas & modal cetak per ruang
    $roomsIndexHtml = $this->actingAs($this->admin)
        ->get(route('cbt.rooms.index'))
        ->assertOk()
        ->getContent();

    expect($roomsIndexHtml)->toContain('roomPrintModal')
        ->and($roomsIndexHtml)->toContain('roomInputProctorSelect')
        ->and($roomsIndexHtml)->toContain($this->secondProctor->name);

    // 2. Pilih pengawas kedua pada Daftar Hadir Per Ruang -> tampil nama & NIP pengawas kedua serta diteruskan ke tautan Berita Acara Ruang
    $dhRoomHtml = $this->actingAs($this->admin)
        ->get(route('cbt.rooms.daftar_hadir', [
            'room_id' => $this->room->id,
            'proctor_id' => $this->secondProctor->id,
        ]))
        ->assertOk()
        ->getContent();

    expect($dhRoomHtml)->toContain('Siti Nurhaliza, S.Pd.')
        ->and($dhRoomHtml)->toContain('199103049999032092')
        ->and($dhRoomHtml)->toContain('proctor_id='.$this->secondProctor->id);

    // 3. Berita Acara Per Ruang dengan input manual pengawas
    $baRoomHtml = $this->actingAs($this->admin)
        ->get(route('cbt.rooms.berita_acara', [
            'room_id' => $this->room->id,
            'proctor_name' => 'Pengawas Eksternal Dinas',
        ]))
        ->assertOk()
        ->getContent();

    expect($baRoomHtml)->toContain('Pengawas Eksternal Dinas');

    // 4. Pilihan pengawas juga bekerja pada Berita Acara & Daftar Hadir per Ujian/Mapel
    $baExamHtml = $this->actingAs($this->admin)
        ->get(route('cbt.documents.berita_acara', [
            'exam' => $this->exam->id,
            'room' => 'Ruang 01',
            'proctor_id' => $this->teacher->id,
        ]))
        ->assertOk()
        ->getContent();

    expect($baExamHtml)->toContain('Drs. Ahmad Pengawas Utama, M.Pd.')
        ->and($baExamHtml)->toContain('198501019999011091');
});

test('semua modal CBT menggunakan x-teleport atau push modals dengan z-index di atas navbar dan tinggi fleksibel agar tidak terpotong', function () {
    // 1. Create a submitted session with essay so modal Koreksi Esai di results.blade.php ikut ter-render
    $qEssay = CbtExamQuestion::create([
        'cbt_exam_id' => $this->exam->id,
        'question_number' => 2,
        'question_type' => 'essay',
        'question_text' => 'Jelaskan Hukum I Newton!',
        'correct_answer' => 'Benda diam tetap diam atau GLB jika resultan gaya nol.',
        'score_weight' => 10,
    ]);
    $session = CbtSession::create([
        'cbt_exam_id' => $this->exam->id,
        'student_id' => $this->student->id,
        'room_name' => 'Ruang 01',
        'status' => 'submitted',
        'submitted_at' => now(),
    ]);
    $session->answers()->create([
        'cbt_exam_question_id' => $qEssay->id,
        'answer' => 'Resultan gaya nol.',
    ]);

    $showHtml = $this->actingAs($this->admin)->get(route('cbt.exams.show', $this->exam->id))->assertOk()->getContent();
    $resultsHtml = $this->actingAs($this->admin)->get(route('cbt.exams.results', $this->exam->id))->assertOk()->getContent();
    $monitorHtml = $this->actingAs($this->admin)->get(route('cbt.exams.monitor', $this->exam->id))->assertOk()->getContent();
    $roomsHtml = $this->actingAs($this->admin)->get(route('cbt.rooms.index'))->assertOk()->getContent();
    $roomMonitorHtml = $this->actingAs($this->admin)->get(route('cbt.rooms.monitor'))->assertOk()->getContent();

    // Alpine pages memakai <template x-teleport="body"> + z-index: 120 + max-height + min-h-full
    foreach ([$showHtml, $resultsHtml, $monitorHtml] as $alpineHtml) {
        expect($alpineHtml)->toContain('<template x-teleport="body">')
            ->and($alpineHtml)->toContain('style="z-index: 120;"')
            ->and($alpineHtml)->toContain('max-height: calc(100dvh - 1.5rem);')
            ->and($alpineHtml)->toContain('flex min-h-full');
    }

    expect($showHtml)->toContain('flex min-h-full items-end sm:items-center justify-center')
        ->and($resultsHtml)->toContain('flex min-h-full items-end sm:items-center justify-center');

    expect($showHtml)->toContain('printProctorId');

    // Vanilla JS pages (rooms/index & rooms/monitor) merender modal melalui @stack('modals') SETELAH </main>, bukan di dalam konten utama
    foreach ([$roomsHtml, $roomMonitorHtml] as $vanillaHtml) {
        $mainEndPos = strrpos($vanillaHtml, '</main>');
        $modalPos = strpos($vanillaHtml, 'style="z-index: 120;"');
        expect($mainEndPos)->not->toBeFalse()
            ->and($modalPos)->not->toBeFalse()
            ->and($modalPos)->toBeGreaterThan($mainEndPos)
            ->and($vanillaHtml)->toContain('max-height: calc(100dvh - 1.5rem);');
    }
});
