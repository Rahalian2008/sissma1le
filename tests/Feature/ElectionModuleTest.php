<?php

use App\Models\Election;
use App\Models\ElectionAdditionalVoter;
use App\Models\ElectionCandidate;
use App\Models\ElectionParticipation;
use App\Models\ElectionVote;
use App\Models\Extracurricular;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ElectionService;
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
        ->assertSee('E-VOTING')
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

test('kepala sekolah, guru, and TU can vote online when include_ptk is enabled and are blocked when disabled', function () {
    $admin = User::factory()->create(['role' => 'admin', 'roles' => ['admin']]);

    $kepsekUser = User::factory()->create(['role' => 'kepala_sekolah', 'roles' => ['kepala_sekolah']]);
    $kepsekTeacher = Teacher::create([
        'user_id' => $kepsekUser->id,
        'nip' => '198099992008011901',
        'name' => 'Kepala Sekolah Uji',
        'employment_type' => 'Guru',
        'position' => 'Kepala Sekolah',
        'is_active' => true,
    ]);

    $tuUser = User::factory()->create(['role' => 'tu', 'roles' => ['tu']]);
    $tuTeacher = Teacher::create([
        'user_id' => $tuUser->id,
        'nip' => '199199992020012902',
        'name' => 'Staf TU Uji',
        'employment_type' => 'Tenaga Kependidikan',
        'position' => 'Staf Tata Usaha',
        'is_active' => true,
    ]);

    $satpamUser = User::factory()->create(['role' => 'satpam', 'roles' => ['satpam']]);
    Teacher::create([
        'user_id' => $satpamUser->id,
        'nip' => '199299992021011903',
        'name' => 'Satpam Uji',
        'employment_type' => 'Tenaga Keamanan',
        'position' => 'Satpam',
        'is_active' => true,
    ]);

    $osis = Election::create([
        'title' => 'Pemilihan OSIS GTK Test',
        'category' => 'osis',
        'period_label' => '2026/2027',
        'voter_scope' => 'all_students',
        'include_ptk' => true,
        'status' => 'active',
        'allow_public_quick_count' => true,
        'enable_booth_mode' => true,
        'created_by' => $admin->id,
    ]);

    $cand1 = ElectionCandidate::create([
        'election_id' => $osis->id,
        'candidate_number' => 1,
        'primary_name' => 'Paslon OSIS GTK 1',
    ]);

    // Kepsek votes online
    $this->actingAs($kepsekUser)
        ->post(route('elections.vote', $osis), ['candidate_id' => $cand1->id])
        ->assertRedirect()
        ->assertSessionHas('success');

    // Duplicate vote by Kepsek is rejected
    $this->actingAs($kepsekUser)
        ->post(route('elections.vote', $osis), ['candidate_id' => $cand1->id])
        ->assertRedirect()
        ->assertSessionHas('error');

    // TU votes online
    $this->actingAs($tuUser)
        ->post(route('elections.vote', $osis), ['candidate_id' => $cand1->id])
        ->assertRedirect()
        ->assertSessionHas('success');

    // Satpam is NOT in eligible PTK (only Kepsek, Guru, TU)
    $this->actingAs($satpamUser)
        ->post(route('elections.vote', $osis), ['candidate_id' => $cand1->id])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(ElectionParticipation::where('election_id', $osis->id)->where('voter_type', 'ptk')->count())->toBe(2);
    expect(ElectionVote::where('election_id', $osis->id)->where('voter_group', 'kepala_sekolah')->count())->toBe(1);
    expect(ElectionVote::where('election_id', $osis->id)->where('voter_group', 'tu')->count())->toBe(1);

    // When include_ptk is false, TU cannot vote
    $studentOnlyElection = Election::create([
        'title' => 'Pemilihan Khusus Siswa Test',
        'category' => 'osis',
        'period_label' => '2026/2027',
        'voter_scope' => 'all_students',
        'include_ptk' => false,
        'status' => 'active',
        'created_by' => $admin->id,
    ]);
    $candOnly = ElectionCandidate::create([
        'election_id' => $studentOnlyElection->id,
        'candidate_number' => 1,
        'primary_name' => 'Paslon Siswa',
    ]);

    $this->actingAs($tuUser)
        ->post(route('elections.vote', $studentOnlyElection), ['candidate_id' => $candOnly->id])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(ElectionVote::where('election_id', $studentOnlyElection->id)->count())->toBe(0);
});

test('public live monitor and public bilik suara work without authentication for both students (NISN) and teachers (NIP)', function () {
    $admin = User::factory()->create(['role' => 'admin', 'roles' => ['admin']]);
    $class = SchoolClass::first();

    $student = Student::create([
        'nis' => '252610991',
        'nisn' => '0099887766',
        'name' => 'Siswa Tanpa HP',
        'gender' => 'P',
        'class_id' => $class->id,
        'current_class_level' => $class->grade,
        'current_rombel' => $class->name,
        'is_active' => true,
        'status' => 'aktif',
    ]);

    $guru = Teacher::create([
        'nip' => '198599992010011909',
        'name' => 'Guru Bilik Suara',
        'employment_type' => 'Guru',
        'position' => 'Guru Matematika',
        'is_active' => true,
    ]);

    $election = Election::create([
        'title' => 'Pemilihan OSIS Publik Test',
        'category' => 'osis',
        'period_label' => '2026/2027',
        'voter_scope' => 'all_students',
        'include_ptk' => true,
        'status' => 'active',
        'allow_public_quick_count' => true,
        'enable_booth_mode' => true,
        'created_by' => $admin->id,
    ]);

    $cand1 = ElectionCandidate::create([
        'election_id' => $election->id,
        'candidate_number' => 1,
        'primary_name' => 'Paslon Publik 1',
    ]);

    // Portal gateway surfaces public booth & public monitor links
    $this->get(route('portal.select'))
        ->assertOk()
        ->assertSee('Bilik Suara E-Voting')
        ->assertSee('Monitor Real-Time Pemilihan');

    // Public booth lookup without auth using Student NISN
    $this->get(route('public.elections.booth', ['nisn' => $student->nisn]))
        ->assertOk()
        ->assertSee('Siswa Tanpa HP')
        ->assertSee('Paslon Publik 1');

    // Student votes through Public Bilik Suara without login -> automatically completes & redirects to clean booth URL
    $this->post(route('public.elections.booth.vote', $election), [
        'identifier' => $student->nisn,
        'voter_type' => 'student',
        'voter_id' => $student->id,
        'candidate_id' => $cand1->id,
        'single_election' => '1',
    ])
        ->assertRedirect(route('public.elections.booth', $election))
        ->assertSessionHas('vote_completed');

    // Repeating lookup with same NISN locks ballot (zero Coblos buttons)
    $this->get(route('public.elections.booth', ['nisn' => $student->nisn]))
        ->assertOk()
        ->assertSee('SUDAH MEMILIH')
        ->assertDontSee('COBLOS NO.');

    // Duplicate student vote via Public Bilik Suara fails
    $this->post(route('public.elections.booth.vote', $election), [
        'identifier' => $student->nisn,
        'voter_type' => 'student',
        'voter_id' => $student->id,
        'candidate_id' => $cand1->id,
    ])
        ->assertRedirect()
        ->assertSessionHas('error');

    // Create a User account sharing the same NIP (even if teacher.user_id is null) to verify cross-channel locking
    $guruUserByNip = User::factory()->create([
        'role' => 'guru',
        'roles' => ['guru'],
        'nip' => $guru->nip,
    ]);

    // Teacher votes through Public Bilik Suara using NIP without login -> auto-finishes back to clean booth
    $this->get(route('public.elections.booth', ['nisn' => $guru->nip]))
        ->assertOk()
        ->assertSee('Guru Bilik Suara');

    $this->post(route('public.elections.booth.vote', $election), [
        'identifier' => $guru->nip,
        'voter_type' => 'ptk',
        'voter_id' => $guru->id,
        'candidate_id' => $cand1->id,
        'single_election' => '1',
    ])
        ->assertRedirect(route('public.elections.booth', $election))
        ->assertSessionHas('vote_completed');

    // That teacher CANNOT vote again when logged in via their User account (NIP cross-match lock)
    $this->actingAs($guruUserByNip)
        ->get(route('elections.show', $election))
        ->assertOk()
        ->assertSee('Hak Pilih Sudah Digunakan')
        ->assertDontSee('COBLOS NO.');

    $this->actingAs($guruUserByNip)
        ->post(route('elections.vote', $election), ['candidate_id' => $cand1->id])
        ->assertRedirect()
        ->assertSessionHas('error');

    // Admin account (without teacher row) can vote once and is blocked from a second vote
    $this->actingAs($admin)
        ->post(route('elections.vote', $election), ['candidate_id' => $cand1->id])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->post(route('elections.vote', $election), ['candidate_id' => $cand1->id])
        ->assertRedirect()
        ->assertSessionHas('error');

    // Public Monitor displays page & returns live JSON counts without auth
    $this->get(route('public.elections.monitor', $election))
        ->assertOk()
        ->assertSee('Pemilihan OSIS Publik Test');

    $this->getJson(route('public.elections.monitor.data', $election))
        ->assertOk()
        ->assertJson([
            'public_hidden' => false,
            'participations_count' => 3,
            'student_voted_count' => 1,
            'ptk_voted_count' => 2,
            'votes_cast' => 3,
        ]);

    // Blind mode hides candidate vote tally on public monitor JSON
    $election->update(['allow_public_quick_count' => false]);
    $this->getJson(route('public.elections.monitor.data', $election))
        ->assertOk()
        ->assertJson([
            'public_hidden' => true,
            'participations_count' => 3,
            'student_voted_count' => 1,
            'ptk_voted_count' => 2,
        ])
        ->assertJsonMissingPath('ranked_candidates');
});

test('extracurricular election modal exposes extracurricular type filter, member DPT metadata, and candidate member picker', function () {
    $admin = User::factory()->create(['role' => 'admin', 'roles' => ['admin']]);
    $class = SchoolClass::first();

    $extra = Extracurricular::create([
        'code' => 'EKS-CCTEST-99',
        'name' => 'Computer Club Test',
        'category' => 'Teknologi & Multimedia',
        'is_active' => true,
    ]);

    $member = Student::create([
        'nis' => '252610995',
        'nisn' => '0099887795',
        'name' => 'Anggota CC Satu',
        'gender' => 'L',
        'class_id' => $class->id,
        'current_class_level' => $class->grade,
        'current_rombel' => $class->name,
        'is_active' => true,
        'status' => 'aktif',
    ]);

    DB::table('extracurricular_student')->insert([
        'extracurricular_id' => $extra->id,
        'student_id' => $member->id,
        'role' => 'Anggota',
        'joined_at' => now()->toDateString(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Shortcut on extracurricular attendance page
    $this->actingAs($admin)
        ->get(route('extracurricular.index', ['extra_id' => $extra->id]))
        ->assertOk()
        ->assertSee('E-Voting Ketua');

    // Filtered /pemilihan?category=ekstrakurikuler exposes type filter, extracurricular details & defaults
    $this->actingAs($admin)
        ->get(route('elections.index', ['category' => 'ekstrakurikuler', 'create' => 1, 'extracurricular_id' => $extra->id]))
        ->assertOk()
        ->assertSee('Filter Jenis / Bidang Ekstra')
        ->assertSee('Teknologi & Multimedia')
        ->assertSee('Computer Club Test');

    // Creating extracurricular election restricts DPT to registered members
    $this->actingAs($admin)
        ->post(route('elections.store'), [
            'title' => 'Pemilihan Ketua Computer Club Test 2026/2027',
            'category' => 'ekstrakurikuler',
            'extracurricular_id' => $extra->id,
            'period_label' => '2026/2027',
            'voter_scope' => 'extracurricular_members',
            'status' => 'draft',
        ])
        ->assertRedirect();

    $ekstraElection = Election::where('extracurricular_id', $extra->id)->first();
    expect($ekstraElection)->not->toBeNull();
    expect((bool) $ekstraElection->include_ptk)->toBeFalse();
    expect($ekstraElection->voter_scope)->toBe('extracurricular_members');

    $this->actingAs($admin)
        ->get(route('elections.show', $ekstraElection))
        ->assertOk()
        ->assertSee('Khusus Anggota Computer Club Test')
        ->assertSee('Teknologi & Multimedia');
});

test('public monitor displays rich standby broadcast dashboard when no election exists yet', function () {
    Election::query()->delete();

    $this->get(route('public.elections.monitor'))
        ->assertOk()
        ->assertSee('MODE STANDBY')
        ->assertSee('Total DPT Sekolah Siap')
        ->assertSee('Pemilihan Ketua &amp; Wakil OSIS', false)
        ->assertSee('Buka Bilik Suara (NISN/NIP/DPTb)');
});

test('all_school voter_scope includes all active students, kepala sekolah, guru, and TU in DPT and allows voting', function () {
    $admin = User::factory()->create(['role' => 'admin', 'roles' => ['admin']]);
    $class = SchoolClass::first();

    $studentUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa']]);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'nis' => '252610777',
        'nisn' => '0088776655',
        'name' => 'Siswa Warga Sekolah',
        'gender' => 'L',
        'class_id' => $class->id,
        'current_class_level' => $class->grade,
        'current_rombel' => $class->name,
        'is_active' => true,
        'status' => 'aktif',
    ]);

    $kepsekUser = User::factory()->create([
        'role' => 'kepala_sekolah',
        'roles' => ['kepala_sekolah', 'guru'],
        'nip' => '198009132008011777',
    ]);
    Teacher::create([
        'user_id' => $kepsekUser->id,
        'nip' => '198009132008011777',
        'name' => 'Kepsek Warga Sekolah',
        'employment_type' => 'Guru',
        'position' => 'Kepala Sekolah',
        'is_active' => true,
    ]);

    $tuUser = User::factory()->create([
        'role' => 'tu',
        'roles' => ['tu', 'staff'],
        'nip' => '198604122014021777',
    ]);
    Teacher::create([
        'user_id' => $tuUser->id,
        'nip' => '198604122014021777',
        'name' => 'Staf TU Warga Sekolah',
        'employment_type' => 'Tenaga Kependidikan',
        'position' => 'Staf Tata Usaha',
        'is_active' => true,
    ]);

    // 1. Index create modal shows all DPT scope options including all_school
    $this->actingAs($admin)
        ->get(route('elections.index'))
        ->assertOk()
        ->assertSee('Seluruh Warga SMAN 1 Lengkong')
        ->assertSee('Seluruh Siswa Aktif')
        ->assertSee('Khusus Anggota Ekstrakurikuler Terdaftar')
        ->assertSee('Khusus Siswa Kelas X')
        ->assertSee('Khusus Siswa Kelas XI')
        ->assertSee('Khusus Siswa Kelas XII');

    // 2. Store election with voter_scope=all_school automatically forces include_ptk=true
    $this->actingAs($admin)
        ->post(route('elections.store'), [
            'title' => 'Pemilihan Warga SMAN 1 Lengkong 2026/2027',
            'category' => 'osis',
            'period_label' => '2026/2027',
            'voter_scope' => Election::SCOPE_ALL_SCHOOL,
            'include_ptk' => '0',
            'status' => 'draft',
        ])
        ->assertRedirect();

    $election = Election::where('title', 'Pemilihan Warga SMAN 1 Lengkong 2026/2027')->first();
    expect($election)->not->toBeNull()
        ->and($election->voter_scope)->toBe('all_school')
        ->and((bool) $election->include_ptk)->toBeTrue()
        ->and($election->includesPtk())->toBeTrue()
        ->and($election->scope_label)->toBe('Seluruh Warga SMAN 1 Lengkong (Siswa, Kepsek, Guru & TU)');

    $candidate = ElectionCandidate::create([
        'election_id' => $election->id,
        'candidate_number' => 1,
        'primary_name' => 'Kandidat Warga 1',
    ]);
    $election->update(['status' => Election::STATUS_ACTIVE]);

    // 3. Siswa, Kepsek, and TU can all vote cleanly and once only
    $this->actingAs($studentUser)
        ->post(route('elections.vote', $election), ['candidate_id' => $candidate->id])
        ->assertRedirect();
    $this->actingAs($kepsekUser)
        ->post(route('elections.vote', $election), ['candidate_id' => $candidate->id])
        ->assertRedirect();
    $this->actingAs($tuUser)
        ->post(route('elections.vote', $election), ['candidate_id' => $candidate->id])
        ->assertRedirect();

    expect(ElectionVote::where('election_id', $election->id)->count())->toBe(3);

    // 4. Updating to all_students with include_ptk=0 blocks TU voter while keeping students
    $this->actingAs($admin)
        ->put(route('elections.update', $election), [
            'title' => $election->title,
            'category' => 'osis',
            'period_label' => '2026/2027',
            'voter_scope' => Election::SCOPE_ALL_STUDENTS,
            'include_ptk' => '0',
            'status' => 'active',
        ])
        ->assertRedirect();

    $election->refresh();
    expect($election->voter_scope)->toBe('all_students')
        ->and((bool) $election->include_ptk)->toBeFalse()
        ->and($election->includesPtk())->toBeFalse();
});

test('public monitor standby mode prevents horizontal clipping and removes conflicting tailwind cdn', function () {
    $response = $this->get(route('public.elections.monitor'));

    $response->assertOk()
        ->assertDontSee('cdn.tailwindcss.com')
        ->assertDontSee('*Blind Voting*')
        ->assertSee('btn-monitor-booth')
        ->assertSee('flex-1 min-w-0 overflow-hidden')
        ->assertSee('<em>Blind Voting</em>', false);
});

test('panitia can manage additional voters (DPTb) with rule guards and voters can cast secret ballot once', function () {
    $admin = User::factory()->create([
        'role' => 'wakasek_kesiswaan',
        'roles' => ['wakasek_kesiswaan'],
    ]);

    $class = SchoolClass::create(['name' => 'XII-1', 'grade' => 'XII', 'major' => 'Umum']);

    $existingStudent = Student::create([
        'nis' => '2526001',
        'nisn' => '0099887766',
        'name' => 'Siswa Terdaftar DPT',
        'gender' => 'L',
        'class_id' => $class->id,
        'current_rombel' => 'XII-1',
        'current_class_level' => 'XII',
        'is_active' => true,
    ]);

    $existingTeacher = Teacher::create([
        'nip' => '198801012015011001',
        'name' => 'Guru Terdaftar DPT',
        'employment_type' => 'Guru',
        'position' => 'Guru Matematika',
        'gender' => 'P',
        'is_active' => true,
    ]);

    $election = Election::create([
        'title' => 'Pemilihan Raya OSIS & Sekolah 2026',
        'slug' => 'pemilihan-raya-osis-2026',
        'category' => Election::CATEGORY_OSIS,
        'period_label' => '2026/2027',
        'status' => Election::STATUS_ACTIVE,
        'voter_scope' => Election::SCOPE_ALL_SCHOOL,
        'include_ptk' => true,
        'allow_public_quick_count' => true,
        'enable_booth_mode' => true,
        'created_by' => $admin->id,
    ]);

    $candidate = ElectionCandidate::create([
        'election_id' => $election->id,
        'candidate_number' => 1,
        'primary_name' => 'Paslon Nomor Satu',
    ]);

    // 1. DPT tab displays DPTb registration form and rules
    $this->actingAs($admin)
        ->get(route('elections.show', ['election' => $election, 'tab' => 'dpt']))
        ->assertOk()
        ->assertSee('Formulir Pendaftaran Pemilih Tambahan')
        ->assertSee('Pihak Luar / Tamu Khusus');

    // 2. Register Siswa, Guru, and Pihak Luar into DPTb
    $this->actingAs($admin)
        ->post(route('elections.additional_voters.store', $election), [
            'voter_category' => ElectionAdditionalVoter::CATEGORY_SISWA,
            'full_name' => 'Siswa Pindahan Baru',
            'identity_number' => '0099001122',
            'unit_or_origin' => 'X-1',
            'gender' => 'P',
            'reason' => 'Siswa mutasi masuk belum tercatat di Dapodik',
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('elections.additional_voters.store', $election), [
            'voter_category' => ElectionAdditionalVoter::CATEGORY_GURU,
            'full_name' => 'Guru Tamu Fisika',
            'identity_number' => '3204000011110002',
            'unit_or_origin' => 'Guru Honorer / Tamu',
            'gender' => 'L',
            'reason' => 'Guru baru belum terdata pada tabel GTK induk',
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('elections.additional_voters.store', $election), [
            'voter_category' => ElectionAdditionalVoter::CATEGORY_PIHAK_LUAR,
            'full_name' => 'H. Ketua Komite Sekolah',
            'identity_number' => '3204998877660001',
            'unit_or_origin' => 'Komite Sekolah SMAN 1 Lengkong',
            'gender' => 'L',
            'reason' => 'Undangan resmi Komite Sekolah sesuai SK Panitia',
        ])
        ->assertRedirect();

    $pihakLuar = ElectionAdditionalVoter::where('identity_number', '3204998877660001')->first();
    $siswaTambahan = ElectionAdditionalVoter::where('identity_number', '0099001122')->first();
    $guruTambahan = ElectionAdditionalVoter::where('identity_number', '3204000011110002')->first();

    expect($pihakLuar)->not->toBeNull()
        ->and($pihakLuar->voter_code)->toStartWith('DPTB-')
        ->and($siswaTambahan)->not->toBeNull()
        ->and($guruTambahan)->not->toBeNull();

    // 3. Reject duplicate DPTb identity & automatic DPT duplication
    $this->actingAs($admin)
        ->post(route('elections.additional_voters.store', $election), [
            'voter_category' => ElectionAdditionalVoter::CATEGORY_PIHAK_LUAR,
            'full_name' => 'Duplikat Komite',
            'identity_number' => '3204998877660001',
            'unit_or_origin' => 'Komite Sekolah',
            'gender' => 'L',
            'reason' => 'Percobaan pendaftaran ganda',
        ])
        ->assertSessionHasErrors('identity_number');

    $this->actingAs($admin)
        ->post(route('elections.additional_voters.store', $election), [
            'voter_category' => ElectionAdditionalVoter::CATEGORY_SISWA,
            'full_name' => $existingStudent->name,
            'identity_number' => $existingStudent->nisn,
            'unit_or_origin' => 'XII-1',
            'gender' => 'L',
            'reason' => 'Percobaan duplikasi DPT siswa',
        ])
        ->assertSessionHasErrors('identity_number');

    $this->actingAs($admin)
        ->post(route('elections.additional_voters.store', $election), [
            'voter_category' => ElectionAdditionalVoter::CATEGORY_GURU,
            'full_name' => $existingTeacher->name,
            'identity_number' => $existingTeacher->nip,
            'unit_or_origin' => 'Guru Matematika',
            'gender' => 'P',
            'reason' => 'Percobaan duplikasi DPT guru',
        ])
        ->assertSessionHasErrors('identity_number');

    // 4. Pihak Luar votes once via TPS Bilik lookup + vote using NIK
    $this->actingAs($admin)
        ->postJson(route('elections.booth.lookup', $election), ['identifier' => '3204998877660001'])
        ->assertOk()
        ->assertJsonPath('cast_method', 'booth_dptb')
        ->assertJsonPath('student.voter_type', 'additional')
        ->assertJsonPath('student.id', $pihakLuar->id);

    $this->actingAs($admin)
        ->postJson(route('elections.booth.vote', $election), [
            'voter_type' => 'additional',
            'student_id' => $pihakLuar->id,
            'candidate_id' => $candidate->id,
            'cast_method' => 'booth_dptb',
        ])
        ->assertOk()
        ->assertJsonPath('ok', true);

    // Second TPS lookup with ticket code must block double voting
    $this->actingAs($admin)
        ->postJson(route('elections.booth.lookup', $election), ['identifier' => $pihakLuar->voter_code])
        ->assertStatus(422)
        ->assertJsonPath('has_voted', true);

    // Attempting to delete DPTb voter after voting is blocked
    $this->actingAs($admin)
        ->delete(route('elections.additional_voters.destroy', [$election, $pihakLuar]))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($pihakLuar->fresh())->not->toBeNull();

    // 5. Siswa Tambahan votes once via Public Bilik Suara using generated DPTB ticket
    $this->get(route('public.elections.booth', ['nisn' => $siswaTambahan->voter_code]))
        ->assertOk()
        ->assertSee('Siswa Pindahan Baru')
        ->assertSee($siswaTambahan->voter_code);

    $this->post(route('public.elections.booth.vote', $election), [
        'identifier' => $siswaTambahan->voter_code,
        'voter_type' => 'additional',
        'voter_id' => $siswaTambahan->id,
        'candidate_id' => $candidate->id,
        'cast_method' => 'booth_dptb',
        'single_election' => '0',
    ])->assertRedirect()->assertSessionHas('vote_completed');

    // Deleting an unvoted DPTb voter succeeds
    $this->actingAs($admin)
        ->delete(route('elections.additional_voters.destroy', [$election, $guruTambahan]))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($guruTambahan->fresh())->toBeNull();

    // 6. Verify anonymous votes, analytics, printable DPT, and Berita Acara
    expect(ElectionVote::where('election_id', $election->id)->where('voter_group', 'pihak_luar')->count())->toBe(1)
        ->and(ElectionVote::where('election_id', $election->id)->where('voter_group', 'siswa')->count())->toBe(1)
        ->and(ElectionParticipation::where('election_id', $election->id)->where('voter_type', 'additional')->count())->toBe(2);

    $analytics = app(ElectionService::class)->getAnalytics($election);
    expect($analytics['additional_dpt_count'])->toBe(2)
        ->and($analytics['additional_voted_count'])->toBe(2)
        ->and($analytics['dpt_count'])->toBe($analytics['student_dpt_count'] + $analytics['ptk_dpt_count'] + $analytics['additional_dpt_count'])
        ->and($analytics['method_breakdown']['booth_dptb'])->toBe(2)
        ->and($analytics['voter_group_breakdown']['pihak_luar'])->toBe(1);

    $this->actingAs($admin)
        ->get(route('elections.print_dpt', $election))
        ->assertOk()
        ->assertSee('DAFTAR HADIR PEMILIH TAMBAHAN (DPTb')
        ->assertSee('H. Ketua Komite Sekolah')
        ->assertSee('Siswa Pindahan Baru')
        ->assertSee('Hadir / Terverifikasi');

    $this->actingAs($admin)
        ->get(route('elections.print_minutes', $election))
        ->assertOk()
        ->assertSee('DPTb');
});

test('berita acara puts wakasek kesiswaan from master data in center with candidate and witness signatures', function () {
    $admin = User::factory()->create(['role' => 'admin', 'roles' => ['admin']]);

    $wakasekUser = User::factory()->create([
        'name' => 'Dra. Wakasek Master Data',
        'nip' => '197503102006042001',
        'role' => 'wakasek_kesiswaan',
        'roles' => ['wakasek_kesiswaan', 'guru'],
    ]);

    Teacher::create([
        'user_id' => $wakasekUser->id,
        'nip' => '197503102006042001',
        'name' => 'Wakasek Master Data',
        'title_prefix' => 'Dra.',
        'title_suffix' => 'M.Pd.',
        'employment_type' => 'Guru',
        'position' => 'Wakil Kepala Sekolah Bidang Kesiswaan',
        'title' => 'Wakasek Bid. Kesiswaan',
        'gender' => 'P',
        'is_active' => true,
    ]);

    $election = Election::create([
        'title' => 'Pemilihan Ketua OSIS 2026/2027',
        'slug' => 'pemilihan-ketua-osis-2627',
        'category' => Election::CATEGORY_OSIS,
        'period_label' => '2026/2027',
        'status' => Election::STATUS_ACTIVE,
        'voter_scope' => Election::SCOPE_ALL_SCHOOL,
        'include_ptk' => true,
        'allow_public_quick_count' => true,
        'enable_booth_mode' => true,
        'created_by' => $admin->id,
    ]);

    ElectionCandidate::create([
        'election_id' => $election->id,
        'candidate_number' => 1,
        'primary_name' => 'Calon Ketua Satu',
        'primary_class' => 'X Merdeka 7',
        'secondary_name' => 'Calon Wakil Satu',
        'secondary_class' => 'X Merdeka 1',
    ]);

    $res = $this->actingAs($admin)
        ->get(route('elections.print_minutes', $election))
        ->assertOk()
        ->assertSee('Dra. Wakasek Master Data, M.Pd.')
        ->assertSee('197503102006042001')
        ->assertSee('Pernyataan Persetujuan &amp; Tanda Tangan Kandidat / Pasangan Calon', false)
        ->assertSee('Pengesahan Saksi-Saksi Pemungutan &amp; Penghitungan Suara', false)
        ->assertSee('Saksi Paslon No. Urut 01')
        ->assertSee('Calon Ketua Satu');

    // Verify Wakasek Bidang Kesiswaan sits between Kepala Sekolah (left) and Ketua Panitia (right)
    $html = $res->getContent();
    $posSignTable = strpos($html, '<table class="sign-table">');
    $posKepsek = strpos($html, 'Mengesahkan,', $posSignTable);
    $posWakasek = strpos($html, '<strong>Wakasek Bidang Kesiswaan</strong>', $posSignTable);
    $posPanitia = strpos($html, '<strong>Ketua Panitia Pemilihan / MPK</strong>', $posSignTable);
    expect($posSignTable)->not->toBeFalse()
        ->and($posKepsek)->not->toBeFalse()
        ->and($posWakasek)->toBeGreaterThan($posKepsek)
        ->and($posPanitia)->toBeGreaterThan($posWakasek);
});

test('attendance register automatically marks logged-in voters as hadir terverifikasi and monitor renders photo slots', function () {
    $admin = User::factory()->create(['role' => 'admin', 'roles' => ['admin']]);
    $class = SchoolClass::create(['name' => 'X-7', 'grade' => 'X', 'major' => 'Umum']);

    $studentUser = User::factory()->create(['role' => 'siswa', 'roles' => ['siswa']]);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'nis' => '2526991',
        'nisn' => '0099112233',
        'name' => 'Siswa Login Hadir',
        'gender' => 'L',
        'class_id' => $class->id,
        'current_rombel' => 'X-7',
        'current_class_level' => 'X',
        'is_active' => true,
    ]);

    $ptkUser = User::factory()->create(['role' => 'guru', 'roles' => ['guru'], 'nip' => '198905052019031009']);
    Teacher::create([
        'user_id' => $ptkUser->id,
        'nip' => '198905052019031009',
        'name' => 'Guru Login Hadir',
        'employment_type' => 'Guru',
        'position' => 'Guru Kimia',
        'gender' => 'L',
        'is_active' => true,
    ]);

    $election = Election::create([
        'title' => 'Pemilihan OSIS Foto Monitor',
        'slug' => 'pemilihan-osis-foto-monitor',
        'category' => Election::CATEGORY_OSIS,
        'period_label' => '2026/2027',
        'status' => Election::STATUS_ACTIVE,
        'voter_scope' => Election::SCOPE_ALL_SCHOOL,
        'include_ptk' => true,
        'allow_public_quick_count' => true,
        'enable_booth_mode' => true,
        'created_by' => $admin->id,
    ]);

    $candidate = ElectionCandidate::create([
        'election_id' => $election->id,
        'candidate_number' => 1,
        'primary_student_id' => $student->id,
        'primary_name' => 'Kandidat Berfoto',
        'primary_class' => 'X-7',
        'secondary_name' => 'Wakil Berfoto',
        'secondary_class' => 'X-1',
    ]);

    $this->actingAs($studentUser)->post(route('elections.vote', $election), ['candidate_id' => $candidate->id])->assertRedirect();
    $this->actingAs($ptkUser)->post(route('elections.vote', $election), ['candidate_id' => $candidate->id])->assertRedirect();

    $this->actingAs($admin)
        ->get(route('elections.show', ['election' => $election, 'tab' => 'dpt']))
        ->assertOk()
        ->assertSee('Hadir / Terverifikasi')
        ->assertSee('Daftar Hadir Kepala Sekolah, Guru &amp; Staf TU', false);

    $this->actingAs($admin)
        ->get(route('elections.print_dpt', $election))
        ->assertOk()
        ->assertSee('Hadir / Terverifikasi')
        ->assertSee('DAFTAR HADIR PEMILIH TAMBAHAN (DPTb')
        ->assertSee('Siswa Login Hadir')
        ->assertSee('Guru Login Hadir');

    $this->get(route('public.elections.monitor', $election))
        ->assertOk()
        ->assertSee('monitor-photo-frame')
        ->assertSee('Foto Paslon')
        ->assertSee('Kandidat Berfoto');
});
