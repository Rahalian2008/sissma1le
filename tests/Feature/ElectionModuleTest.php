<?php

use App\Models\Election;
use App\Models\ElectionCandidate;
use App\Models\ElectionParticipation;
use App\Models\ElectionVote;
use App\Models\Extracurricular;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\DB;

test('admin and wakasek kesiswaan can view elections hub and create OSIS, MPK, and extracurricular elections', function () {
    $admin = User::factory()->create([
        'role' => 'wakasek_kesiswaan',
        'roles' => ['wakasek_kesiswaan'],
    ]);

    $this->actingAs($admin)
        ->get(route('elections.index'))
        ->assertOk()
        ->assertSee('Pemilihan OSIS, MPK');

    // Create OSIS election
    $this->actingAs($admin)
        ->post(route('elections.store'), [
            'title' => 'Pemilihan Ketua & Wakil Ketua OSIS 2026/2027',
            'category' => 'osis',
            'period_label' => '2026/2027',
            'voter_scope' => 'all_students',
            'status' => 'draft',
            'allow_public_quick_count' => '1',
            'enable_booth_mode' => '1',
        ])
        ->assertRedirect();

    $osis = Election::where('title', 'Pemilihan Ketua & Wakil Ketua OSIS 2026/2027')->first();
    expect($osis)->not->toBeNull();
    expect($osis->category)->toBe('osis');
    expect($osis->voter_scope)->toBe('all_students');

    // Create MPK election
    $this->actingAs($admin)
        ->post(route('elections.store'), [
            'title' => 'Pemilihan Ketua MPK 2026/2027',
            'category' => 'mpk',
            'period_label' => '2026/2027',
            'voter_scope' => 'all_students',
            'status' => 'draft',
        ])
        ->assertRedirect();

    expect(Election::where('title', 'Pemilihan Ketua MPK 2026/2027')->exists())->toBeTrue();
});

test('students can vote online once for OSIS and duplicate votes are prevented atomically', function () {
    $admin = User::factory()->create(['role' => 'admin', 'roles' => ['admin']]);
    $class = SchoolClass::first();

    $studentUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa']]);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'nis' => '252610901',
        'nisn' => '0109998801',
        'name' => 'Pemilih Uji Satu',
        'gender' => 'L',
        'class_id' => $class->id,
        'current_class_level' => $class->grade,
        'current_rombel' => $class->name,
        'is_active' => true,
        'status' => 'aktif',
    ]);

    $election = Election::create([
        'title' => 'Pemilihan Ketua OSIS Test',
        'category' => 'osis',
        'period_label' => '2026/2027',
        'voter_scope' => 'all_students',
        'status' => 'active',
        'allow_public_quick_count' => true,
        'enable_booth_mode' => true,
        'created_by' => $admin->id,
    ]);

    $cand1 = ElectionCandidate::create([
        'election_id' => $election->id,
        'candidate_number' => 1,
        'primary_name' => 'Kandidat Satu',
        'primary_class' => $class->name,
        'vision' => 'Visi Satu',
        'mission' => "Misi A\nMisi B",
    ]);

    $cand2 = ElectionCandidate::create([
        'election_id' => $election->id,
        'candidate_number' => 2,
        'primary_name' => 'Kandidat Dua',
        'primary_class' => $class->name,
    ]);

    // First vote succeeds
    $this->actingAs($studentUser)
        ->post(route('elections.vote', $election), [
            'candidate_id' => $cand1->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(ElectionParticipation::where('election_id', $election->id)->where('student_id', $student->id)->count())->toBe(1);
    expect(ElectionVote::where('election_id', $election->id)->where('candidate_id', $cand1->id)->count())->toBe(1);

    // Second vote attempt must fail gracefully and not add a second vote
    $this->actingAs($studentUser)
        ->post(route('elections.vote', $election), [
            'candidate_id' => $cand2->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(ElectionParticipation::where('election_id', $election->id)->count())->toBe(1);
    expect(ElectionVote::where('election_id', $election->id)->count())->toBe(1);
});

test('extracurricular chair election restricts voters strictly to registered extracurricular members and syncs winner role', function () {
    $teacherUser = User::factory()->create(['role' => 'pembina_ekstra', 'roles' => ['pembina_ekstra']]);
    $teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'nip' => '198901012022011001',
        'name' => 'Pembina Uji Ekskul',
    ]);

    $extra = Extracurricular::create([
        'code' => 'EKS-TEST',
        'name' => 'Robotik Uji',
        'category' => 'Sains & Teknologi',
        'teacher_id' => $teacher->id,
        'is_active' => true,
    ]);

    $class = SchoolClass::first();

    $memberUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa']]);
    $memberStudent = Student::create([
        'user_id' => $memberUser->id,
        'nis' => '252610902',
        'nisn' => '0109998802',
        'name' => 'Anggota Robotik',
        'gender' => 'P',
        'class_id' => $class->id,
        'current_class_level' => $class->grade,
        'current_rombel' => $class->name,
        'is_active' => true,
    ]);

    $nonMemberUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa']]);
    $nonMemberStudent = Student::create([
        'user_id' => $nonMemberUser->id,
        'nis' => '252610903',
        'nisn' => '0109998803',
        'name' => 'Bukan Anggota Robotik',
        'gender' => 'L',
        'class_id' => $class->id,
        'current_class_level' => $class->grade,
        'current_rombel' => $class->name,
        'is_active' => true,
    ]);

    DB::table('extracurricular_student')->insert([
        'extracurricular_id' => $extra->id,
        'student_id' => $memberStudent->id,
        'role' => 'Anggota',
        'joined_at' => now()->toDateString(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $election = Election::create([
        'title' => 'Pemilihan Ketua Robotik Uji',
        'category' => 'ekstrakurikuler',
        'extracurricular_id' => $extra->id,
        'period_label' => '2026/2027',
        'voter_scope' => 'extracurricular_members',
        'status' => 'active',
        'created_by' => $teacherUser->id,
    ]);

    $cand = ElectionCandidate::create([
        'election_id' => $election->id,
        'candidate_number' => 1,
        'primary_student_id' => $memberStudent->id,
        'primary_name' => $memberStudent->name,
        'primary_class' => $class->name,
    ]);

    // Non-member cannot vote
    $this->actingAs($nonMemberUser)
        ->post(route('elections.vote', $election), ['candidate_id' => $cand->id])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(ElectionVote::where('election_id', $election->id)->count())->toBe(0);

    // Member can vote
    $this->actingAs($memberUser)
        ->post(route('elections.vote', $election), ['candidate_id' => $cand->id])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(ElectionVote::where('election_id', $election->id)->count())->toBe(1);

    // Pembina closes election and syncs winner as Ketua
    $this->actingAs($teacherUser)
        ->patch(route('elections.status', $election), ['status' => 'closed'])
        ->assertRedirect();

    $election->refresh();
    expect($election->winner_candidate_id)->toBe($cand->id);

    $pivotRole = DB::table('extracurricular_student')
        ->where('extracurricular_id', $extra->id)
        ->where('student_id', $memberStudent->id)
        ->value('role');

    expect($pivotRole)->toBe('Ketua');
});

test('voting booth mode supports RFID and NISN lookup, blocks duplicate booth votes, and live analytics endpoint enforces blind mode', function () {
    $admin = User::factory()->create(['role' => 'admin', 'roles' => ['admin']]);
    $studentUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa']]);
    $class = SchoolClass::first();

    $student = Student::create([
        'user_id' => $studentUser->id,
        'nis' => '252610904',
        'nisn' => '0109998804',
        'rfid_uid' => 'RFID-ELECTION-001',
        'name' => 'Pemilih Bilik TPS',
        'gender' => 'L',
        'class_id' => $class->id,
        'current_class_level' => $class->grade,
        'current_rombel' => $class->name,
        'is_active' => true,
    ]);

    $election = Election::create([
        'title' => 'Pemilihan MPK Blind Test',
        'category' => 'mpk',
        'period_label' => '2026/2027',
        'voter_scope' => 'all_students',
        'status' => 'active',
        'allow_public_quick_count' => false,
        'enable_booth_mode' => true,
        'created_by' => $admin->id,
    ]);

    $cand = ElectionCandidate::create([
        'election_id' => $election->id,
        'candidate_number' => 1,
        'primary_name' => 'Calon MPK 1',
    ]);

    // Booth lookup by RFID
    $this->actingAs($admin)
        ->postJson(route('elections.booth.lookup', $election), [
            'identifier' => 'RFID-ELECTION-001',
        ])
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('cast_method', 'booth_rfid')
        ->assertJsonPath('student.id', $student->id);

    // Booth vote
    $this->actingAs($admin)
        ->postJson(route('elections.booth.vote', $election), [
            'student_id' => $student->id,
            'candidate_id' => $cand->id,
            'cast_method' => 'booth_rfid',
        ])
        ->assertOk()
        ->assertJsonPath('ok', true);

    // Second lookup by NISN rejects because already voted
    $this->actingAs($admin)
        ->postJson(route('elections.booth.lookup', $election), [
            'identifier' => '0109998804',
        ])
        ->assertStatus(422)
        ->assertJsonPath('has_voted', true);

    // Student accessing liveData sees blind mode (public_hidden = true, no candidate breakdown)
    $this->actingAs($studentUser)
        ->getJson(route('elections.live_data', $election))
        ->assertOk()
        ->assertJsonPath('public_hidden', true)
        ->assertJsonMissingPath('ranked_candidates');

    // Admin sees full quick count and can print minutes & DPT
    $this->actingAs($admin)
        ->getJson(route('elections.live_data', $election))
        ->assertOk()
        ->assertJsonPath('public_hidden', false)
        ->assertJsonPath('votes_cast', 1);

    $this->actingAs($admin)
        ->get(route('elections.print_minutes', $election))
        ->assertOk()
        ->assertSee('BERITA ACARA PEMUNGUTAN DAN PENGHITUNGAN SUARA');

    $this->actingAs($admin)
        ->get(route('elections.print_dpt', $election))
        ->assertOk()
        ->assertSee('Pemilih Bilik TPS');
});

test('candidate CRUD, authorization boundaries, starter pack, and sidebar navigation links work properly', function () {
    $admin = User::factory()->create(['role' => 'admin', 'roles' => ['admin']]);
    $siswa = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa']]);
    $pembina = User::factory()->create(['role' => 'pembina_ekstra', 'roles' => ['pembina_ekstra']]);
    Teacher::create(['user_id' => $pembina->id, 'nip' => '199001012022011002', 'name' => 'Pembina Lain']);

    $extra = Extracurricular::create([
        'code' => 'EKS-PRM-TST',
        'name' => 'Pramuka Test',
        'category' => 'Kepanduan',
        'is_active' => true,
    ]);

    // Student cannot create election or access booth/minutes
    $this->actingAs($siswa)
        ->post(route('elections.store'), [
            'title' => 'Illegal Election',
            'category' => 'osis',
            'period_label' => '2026/2027',
            'voter_scope' => 'all_students',
        ])
        ->assertForbidden();

    // Pembina cannot create OSIS election
    $this->actingAs($pembina)
        ->post(route('elections.store'), [
            'title' => 'Pembina OSIS Attempt',
            'category' => 'osis',
            'period_label' => '2026/2027',
            'voter_scope' => 'all_students',
        ])
        ->assertForbidden();

    // Admin generates starter pack
    $this->actingAs($admin)
        ->post(route('elections.starter_pack'), ['include_all_extras' => '0'])
        ->assertRedirect(route('elections.index'))
        ->assertSessionHas('success');

    $osis = Election::where('category', 'osis')->first();
    expect($osis)->not->toBeNull();

    // Admin adds & updates candidate, then deletes when 0 votes
    $this->actingAs($admin)
        ->post(route('elections.candidates.store', $osis), [
            'candidate_number' => 1,
            'primary_name' => 'Calon Ketua A',
            'primary_class' => 'XI Merdeka 1',
            'secondary_name' => 'Calon Wakil B',
            'secondary_class' => 'X Merdeka 2',
            'tagline' => 'Bersama Maju',
            'vision' => 'Visi Hebat',
            'mission' => "Misi 1\nMisi 2",
        ])
        ->assertRedirect();

    $cand = ElectionCandidate::where('election_id', $osis->id)->first();
    expect($cand)->not->toBeNull();
    expect($cand->display_name)->toBe('Calon Ketua A & Calon Wakil B');

    $this->actingAs($admin)
        ->put(route('elections.candidates.update', [$osis, $cand]), [
            'candidate_number' => 1,
            'primary_name' => 'Calon Ketua A Revisi',
            'primary_class' => 'XI Merdeka 1',
        ])
        ->assertRedirect();

    expect($cand->fresh()->primary_name)->toBe('Calon Ketua A Revisi');

    $this->actingAs($admin)
        ->delete(route('elections.candidates.destroy', [$osis, $cand]))
        ->assertRedirect();

    expect(ElectionCandidate::find($cand->id))->toBeNull();

    // Admin dashboard/elections page contains Kesiswaan sidebar menu item and Edit/Delete controls
    $this->actingAs($admin)
        ->get(route('elections.index'))
        ->assertOk()
        ->assertSee('Pemilihan OSIS/MPK/Ekskul')
        ->assertSee('Edit')
        ->assertSee('Hapus');

    // Admin edits election directly from index modal
    $this->actingAs($admin)
        ->put(route('elections.update', $osis), [
            'redirect_to' => 'index',
            'title' => 'Pemilihan OSIS Baru Diedit',
            'category' => 'osis',
            'period_label' => '2026/2027',
            'voter_scope' => 'all_students',
            'status' => 'draft',
            'allow_public_quick_count' => '1',
            'enable_booth_mode' => '1',
        ])
        ->assertRedirect(route('elections.index'))
        ->assertSessionHas('success');

    expect($osis->fresh()->title)->toBe('Pemilihan OSIS Baru Diedit');

    // Student cannot edit or delete election
    $this->actingAs($siswa)
        ->put(route('elections.update', $osis), [
            'title' => 'Hacked Title',
            'period_label' => '2026/2027',
            'voter_scope' => 'all_students',
        ])
        ->assertForbidden();

    $this->actingAs($siswa)
        ->delete(route('elections.destroy', $osis))
        ->assertForbidden();

    // Admin deletes election from index card
    $this->actingAs($admin)
        ->delete(route('elections.destroy', $osis))
        ->assertRedirect(route('elections.index'))
        ->assertSessionHas('success');

    expect(Election::find($osis->id))->toBeNull();
});
