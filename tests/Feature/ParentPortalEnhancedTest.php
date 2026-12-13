<?php

use App\Models\AcademicYear;
use App\Models\CurriculumTimetable;
use App\Models\CurriculumTimetableEntry;
use App\Models\CurriculumTimetablePeriod;
use App\Models\Election;
use App\Models\ElectionParticipation;
use App\Models\KurnasHomeroomRecord;
use App\Models\KurnasTranscript;
use App\Models\SchoolClass;
use App\Models\SchoolIdentity;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\CurriculumTimetableService;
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

test('parent portal without login displays latest modules including master jadwal kbm, kurnas completeness, lms tracking, and e-voting status', function () {
    $year = AcademicYear::where('is_active', true)->first()
        ?? AcademicYear::create([
            'name' => '2025/2026',
            'semester' => '1',
            'is_active' => true,
            'start_date' => '2025-07-14',
            'end_date' => '2026-06-26',
        ]);

    $schoolClass = SchoolClass::create(['name' => 'XI-Portal-Baru', 'grade' => 'XI', 'academic_year_id' => $year->id]);
    $student = Student::create([
        'nis' => '20258877',
        'nisn' => '0088776655',
        'name' => 'Siswa Portal Lengkap',
        'gender' => 'P',
        'class_id' => $schoolClass->id,
        'academic_year_id' => $year->id,
        'is_active' => true,
    ]);

    $subject = Subject::firstOrCreate(['code' => 'INF-PRT'], ['name' => 'Informatika Terpadu', 'grade' => 'XI', 'group' => 'A', 'kkm' => 75, 'is_active' => true]);
    $teacher = Teacher::create(['name' => 'Guru Portal Terbaru', 'gender' => 'P', 'is_active' => true]);

    $timetable = CurriculumTimetable::create([
        'name' => 'Jadwal KBM Portal Orang Tua',
        'academic_year_id' => $year->id,
        'semester' => '1',
        'preset_key' => 'sman1_47jp',
        'status' => 'published',
        'is_active' => true,
        'published_at' => now(),
    ]);
    app(CurriculumTimetableService::class)->seedPresetPeriods($timetable, 'sman1_47jp');
    $senin1 = CurriculumTimetablePeriod::where('timetable_id', $timetable->id)->where('day', 'Senin')->where('period_number', 1)->firstOrFail();

    CurriculumTimetableEntry::create([
        'timetable_id' => $timetable->id,
        'period_id' => $senin1->id,
        'school_class_id' => $schoolClass->id,
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'day' => 'Senin',
        'period_number' => 1,
        'start_time' => $senin1->start_time,
        'end_time' => $senin1->end_time,
    ]);

    KurnasHomeroomRecord::create([
        'school_class_id' => $schoolClass->id,
        'student_id' => $student->id,
        'academic_year_id' => $year->id,
        'semester' => '1',
        'sick' => 1,
        'permission' => 0,
        'absent' => 0,
        'note' => 'Ananda aktif berdiskusi dan tekun.',
        'status_promotion' => 'Naik Kelas',
    ]);

    KurnasTranscript::create([
        'student_id' => $student->id,
        'is_eligible_snbp' => true,
        'status_graduation' => 'Eligible',
    ]);

    $election = Election::create([
        'title' => 'Pemilihan Ketua OSIS 2026',
        'category' => Election::CATEGORY_OSIS,
        'academic_year_id' => $year->id,
        'period_label' => '2026/2027',
        'status' => Election::STATUS_ACTIVE,
        'voter_scope' => Election::SCOPE_ALL_STUDENTS,
    ]);
    ElectionParticipation::create([
        'election_id' => $election->id,
        'voter_type' => 'student',
        'student_id' => $student->id,
        'cast_method' => 'online',
        'receipt_code' => 'EV-TEST-0001',
        'voted_at' => now(),
    ]);

    $response = $this->get(route('parent.portal', ['nisn' => $student->nisn]));
    $response->assertOk()
        ->assertSee('Jadwal KBM Portal Orang Tua')
        ->assertSee('Informatika Terpadu')
        ->assertSee('Presensi Pertemuan Mapel LMS')
        ->assertSee('ELIGIBLE SNBP')
        ->assertSee('Ananda aktif berdiskusi dan tekun.')
        ->assertSee('Pemilihan Ketua OSIS 2026')
        ->assertSee('SUDAH MEMILIH')
        ->assertDontSee('worship_tahfidz', false);
});
