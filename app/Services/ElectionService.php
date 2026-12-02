<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Election;
use App\Models\ElectionCandidate;
use App\Models\ElectionParticipation;
use App\Models\ElectionVote;
use App\Models\Extracurricular;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ElectionService
{
    /**
     * Daftar peran GTK (Kepala Sekolah, Guru, dan Staf TU) yang berhak ikut memilih ketika include_ptk aktif.
     *
     * @var array<int, string>
     */
    public const PTK_VOTER_ROLES = [
        'kepala_sekolah', 'wakasek_kurikulum', 'wakasek_kesiswaan', 'wakasek_humas', 'wakasek_sarpras',
        'kesiswaan', 'koordinator_bk', 'koordinator_keagamaan', 'bk', 'guru_bk',
        'guru', 'wali_kelas', 'guru_piket', 'pembina_ekstra', 'petugas_piket', 'piket',
        'kepala_administrasi', 'kepala_perpustakaan', 'pengelola_perpustakaan', 'pustakawan', 'kepala_laboratorium',
        'tu', 'staff', 'tenaga_administrasi', 'ta_kesiswaan', 'ta_kepegawaian', 'ta_persuratan', 'ta_sarpras',
        'tu_piket', 'bendahara', 'bendahara_bosp', 'bendahara_bopd', 'bendahara_gaji',
        'operator', 'operator_dapodik', 'admin', 'super_admin',
    ];

    /**
     * Query Daftar Pemilih Tetap (DPT) Siswa yang sah untuk sebuah pemilihan.
     */
    public function eligibleVotersQuery(Election $election): Builder
    {
        $query = Student::query()->where('is_active', true);

        return match ($election->voter_scope) {
            Election::SCOPE_EXTRACURRICULAR_MEMBERS => $query->whereHas('extracurriculars', function (Builder $q) use ($election) {
                $q->where('extracurriculars.id', $election->extracurricular_id);
            }),
            Election::SCOPE_GRADE_X => $query->where(function (Builder $q) {
                $q->where('current_class_level', 'X')
                    ->orWhereHas('schoolClass', fn (Builder $cq) => $cq->where('grade', 'X'));
            }),
            Election::SCOPE_GRADE_XI => $query->where(function (Builder $q) {
                $q->where('current_class_level', 'XI')
                    ->orWhereHas('schoolClass', fn (Builder $cq) => $cq->where('grade', 'XI'));
            }),
            Election::SCOPE_GRADE_XII => $query->where(function (Builder $q) {
                $q->where('current_class_level', 'XII')
                    ->orWhereHas('schoolClass', fn (Builder $cq) => $cq->where('grade', 'XII'));
            }),
            default => $query,
        };
    }

    /**
     * Query DPT GTK (Kepala Sekolah, Guru & Staf Tata Usaha).
     */
    public function eligiblePtkQuery(): Builder
    {
        return Teacher::query()
            ->where('is_active', true)
            ->where(function (Builder $q) {
                $q->whereIn('employment_type', ['Guru', 'Tenaga Kependidikan'])
                    ->orWhereNull('employment_type');
            });
    }

    /**
     * Mendapatkan Student hanya jika User benar-benar berstatus akun Siswa (mencegah tumpang tindih user_id lama).
     */
    public function resolveAuthenticatedStudent(User $user): ?Student
    {
        if (! $user->isStudent()) {
            return null;
        }

        return $user->student;
    }

    /**
     * Mendapatkan profil Teacher aktif untuk User yang sedang login (via relasi user_id atau NIP).
     */
    public function resolveAuthenticatedTeacher(User $user): ?Teacher
    {
        if ($user->teacher) {
            return $user->teacher;
        }

        if (! empty($user->nip)) {
            return Teacher::where('nip', trim((string) $user->nip))->first();
        }

        return null;
    }

    /**
     * Memeriksa apakah User merupakan Kepala Sekolah, Guru, atau Staf TU yang berhak memilih.
     */
    public function isUserEligibleAsPtk(User $user): bool
    {
        if ($user->isStudent() || $user->hasRole('orang_tua')) {
            return false;
        }

        $teacher = $this->resolveAuthenticatedTeacher($user);
        if ($teacher && $teacher->is_active && in_array($teacher->employment_type, ['Guru', 'Tenaga Kependidikan', null], true)) {
            return true;
        }

        return $user->hasAnyRole(self::PTK_VOTER_ROLES) || in_array($user->role, self::PTK_VOTER_ROLES, true);
    }

    /**
     * Evaluasi status hak pilih untuk User yang sedang login (Siswa ataupun Kepala Sekolah/Guru/TU).
     *
     * @return array{eligible: bool, has_voted: bool, reason: ?string, participation: ?ElectionParticipation, voter_type: ?string}
     */
    public function evaluateUserVoterStatus(Election $election, User $user): array
    {
        $student = $this->resolveAuthenticatedStudent($user);
        if ($student) {
            return array_merge($this->evaluateVoterStatus($election, $student), ['voter_type' => 'student']);
        }

        if ($this->isUserEligibleAsPtk($user)) {
            $teacher = $this->resolveAuthenticatedTeacher($user);

            return array_merge($this->evaluatePtkVoterStatus($election, $teacher, $user), ['voter_type' => 'ptk']);
        }

        return [
            'eligible' => false,
            'has_voted' => false,
            'reason' => 'Akun Anda tidak termasuk dalam Daftar Pemilih Tetap untuk pemilihan ini.',
            'participation' => null,
            'voter_type' => null,
        ];
    }

    /**
     * Memeriksa hak pilih seorang siswa pada pemilihan tertentu.
     *
     * @return array{eligible: bool, has_voted: bool, reason: ?string, participation: ?ElectionParticipation}
     */
    public function evaluateVoterStatus(Election $election, Student $student): array
    {
        $participation = ElectionParticipation::where('election_id', $election->id)
            ->where('student_id', $student->id)
            ->first();

        if ($participation) {
            return [
                'eligible' => false,
                'has_voted' => true,
                'reason' => 'Anda sudah menggunakan hak pilih pada pemilihan ini.',
                'participation' => $participation,
            ];
        }

        if (! $student->is_active) {
            return [
                'eligible' => false,
                'has_voted' => false,
                'reason' => 'Status kepesertaan siswa tidak aktif dalam DPT.',
                'participation' => null,
            ];
        }

        $isInScope = $this->isStudentInScope($election, $student);
        if (! $isInScope) {
            $reason = $election->voter_scope === Election::SCOPE_EXTRACURRICULAR_MEMBERS
                ? 'Hanya anggota terdaftar ekstrakurikuler '.($election->extracurricular?->name ?? 'terkait').' yang berhak memilih.'
                : 'Anda tidak termasuk dalam daftar pemilih tetap ('.$election->scope_label.') untuk pemilihan ini.';

            return [
                'eligible' => false,
                'has_voted' => false,
                'reason' => $reason,
                'participation' => null,
            ];
        }

        return $this->evaluateElectionReadiness($election);
    }

    /**
     * Memeriksa hak pilih Kepala Sekolah, Guru, atau Staf TU.
     *
     * @return array{eligible: bool, has_voted: bool, reason: ?string, participation: ?ElectionParticipation}
     */
    public function evaluatePtkVoterStatus(Election $election, ?Teacher $teacher = null, ?User $user = null): array
    {
        $resolvedTeacher = $teacher ?: ($user ? $this->resolveAuthenticatedTeacher($user) : null);
        $resolvedUser = $user ?: $resolvedTeacher?->user;
        if (! $resolvedUser && $resolvedTeacher && ! empty($resolvedTeacher->nip)) {
            $resolvedUser = User::where('nip', trim((string) $resolvedTeacher->nip))->first();
        }

        $participation = null;
        if ($resolvedTeacher || $resolvedUser) {
            $participation = ElectionParticipation::where('election_id', $election->id)
                ->where(function (Builder $q) use ($resolvedTeacher, $resolvedUser) {
                    if ($resolvedTeacher) {
                        $q->orWhere('teacher_id', $resolvedTeacher->id);
                    }
                    if ($resolvedUser) {
                        $q->orWhere('user_id', $resolvedUser->id);
                    }
                })
                ->first();
        }

        if ($participation) {
            return [
                'eligible' => false,
                'has_voted' => true,
                'reason' => 'Anda sudah menggunakan hak pilih pada pemilihan ini.',
                'participation' => $participation,
            ];
        }

        if (! $election->includesPtk()) {
            return [
                'eligible' => false,
                'has_voted' => false,
                'reason' => 'Pemilihan ini khusus diperuntukkan bagi peserta didik (pemilih Kepala Sekolah, Guru & TU tidak diaktifkan pada pengaturan pemilihan ini).',
                'participation' => null,
            ];
        }

        if ($resolvedTeacher && ! in_array($resolvedTeacher->employment_type, ['Guru', 'Tenaga Kependidikan', null], true)) {
            return [
                'eligible' => false,
                'has_voted' => false,
                'reason' => 'Hak pilih GTK berlaku untuk Kepala Sekolah, Dewan Guru, dan Staf Tata Usaha.',
                'participation' => null,
            ];
        }

        return $this->evaluateElectionReadiness($election);
    }

    /**
     * Validasi apakah jadwal pemilihan terbuka & kandidat sudah tersedia.
     *
     * @return array{eligible: bool, has_voted: bool, reason: ?string, participation: null}
     */
    protected function evaluateElectionReadiness(Election $election): array
    {
        if (! $election->isVotingOpen()) {
            $state = $election->getEffectiveState();
            $reason = match ($state) {
                'draft' => 'Pemilihan masih berstatus Draf Persiapan dan belum dibuka.',
                'scheduled' => 'Pemungutan suara belum dibuka (dijadwalkan mulai '.$election->starts_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB).',
                'ended' => 'Waktu pemungutan suara telah berakhir.',
                'paused' => 'Pemungutan suara sedang dijeda sementara oleh panitia.',
                'closed' => 'Pemungutan suara telah ditutup resmi.',
                default => 'Pemungutan suara sedang tidak aktif.',
            };

            return [
                'eligible' => false,
                'has_voted' => false,
                'reason' => $reason,
                'participation' => null,
            ];
        }

        if ($election->candidates()->count() === 0) {
            return [
                'eligible' => false,
                'has_voted' => false,
                'reason' => 'Belum ada kandidat yang ditetapkan oleh panitia.',
                'participation' => null,
            ];
        }

        return [
            'eligible' => true,
            'has_voted' => false,
            'reason' => null,
            'participation' => null,
        ];
    }

    /**
     * Cek keanggotaan siswa dalam cakupan pemilih (voter_scope).
     */
    public function isStudentInScope(Election $election, Student $student): bool
    {
        return match ($election->voter_scope) {
            Election::SCOPE_EXTRACURRICULAR_MEMBERS => $election->extracurricular_id
                ? $student->extracurriculars()->where('extracurriculars.id', $election->extracurricular_id)->exists()
                : false,
            Election::SCOPE_GRADE_X => strtoupper((string) ($student->schoolClass?->grade ?? $student->current_class_level)) === 'X',
            Election::SCOPE_GRADE_XI => strtoupper((string) ($student->schoolClass?->grade ?? $student->current_class_level)) === 'XI',
            Election::SCOPE_GRADE_XII => strtoupper((string) ($student->schoolClass?->grade ?? $student->current_class_level)) === 'XII',
            default => true,
        };
    }

    /**
     * Mencoblos / menyimpan suara Siswa secara atomik, anti-duplikat, dan rahasia (Secret Ballot).
     *
     * @throws ValidationException
     */
    public function castVote(
        Election $election,
        ElectionCandidate $candidate,
        Student $student,
        string $castMethod = 'online',
        ?User $actor = null,
        ?string $ipAddress = null
    ): ElectionParticipation {
        if ($candidate->election_id !== $election->id) {
            throw ValidationException::withMessages([
                'candidate_id' => 'Kandidat tidak terdaftar dalam pemilihan ini.',
            ]);
        }

        $lockKey = "election_vote_{$election->id}_student_{$student->id}";

        return Cache::lock($lockKey, 10)->block(5, function () use ($election, $candidate, $student, $castMethod, $actor, $ipAddress) {
            return DB::transaction(function () use ($election, $candidate, $student, $castMethod, $actor, $ipAddress) {
                $freshElection = Election::lockForUpdate()->findOrFail($election->id);
                $evaluation = $this->evaluateVoterStatus($freshElection, $student);

                if (! $evaluation['eligible']) {
                    throw ValidationException::withMessages([
                        'vote' => $evaluation['reason'] ?? 'Anda tidak memenuhi syarat untuk mencoblos saat ini.',
                    ]);
                }

                $alreadyVoted = ElectionParticipation::where('election_id', $freshElection->id)
                    ->where('student_id', $student->id)
                    ->lockForUpdate()
                    ->exists();

                if ($alreadyVoted) {
                    throw ValidationException::withMessages([
                        'vote' => 'Hak pilih Anda sudah tercatat sebelumnya (1 pemilih hanya 1 suara).',
                    ]);
                }

                $now = Carbon::now('Asia/Jakarta');
                $receiptCode = $this->generateUniqueReceiptCode($freshElection->id);

                // Hanya simpan user_id jika pemilih adalah siswa itu sendiri (bukan operator bilik / legacy overlap)
                $voterUserId = ($actor && $actor->isStudent() && $actor->id === $student->user_id)
                    ? $actor->id
                    : null;

                $participation = ElectionParticipation::create([
                    'election_id' => $freshElection->id,
                    'voter_type' => 'student',
                    'student_id' => $student->id,
                    'teacher_id' => null,
                    'user_id' => $voterUserId,
                    'cast_method' => $castMethod,
                    'receipt_code' => $receiptCode,
                    'ip_address' => $ipAddress,
                    'voted_at' => $now,
                ]);

                $classLevel = strtoupper((string) ($student->schoolClass?->grade ?? $student->current_class_level ?? ''));
                if (! in_array($classLevel, ['X', 'XI', 'XII'], true)) {
                    $classLevel = null;
                }

                $gender = strtoupper((string) ($student->gender ?? ''));
                if (! in_array($gender, ['L', 'P'], true)) {
                    $gender = null;
                }

                ElectionVote::create([
                    'election_id' => $freshElection->id,
                    'candidate_id' => $candidate->id,
                    'voter_group' => 'siswa',
                    'voter_class_id' => $student->class_id,
                    'voter_class_level' => $classLevel,
                    'voter_gender' => $gender,
                    'cast_method' => $castMethod,
                    'ballot_signature' => $this->signBallot($freshElection->id, $candidate->id, $now),
                    'created_at' => $now,
                ]);

                AuditLog::log(
                    'election_vote_cast',
                    'ElectionParticipation',
                    $participation->id,
                    null,
                    ['election_id' => $freshElection->id, 'voter_type' => 'student', 'method' => $castMethod, 'receipt_code' => $receiptCode]
                );

                return $participation;
            });
        });
    }

    /**
     * Mencoblos / menyimpan suara Kepala Sekolah, Guru, atau Staf TU secara atomik.
     *
     * @throws ValidationException
     */
    public function castPtkVote(
        Election $election,
        ElectionCandidate $candidate,
        ?Teacher $teacher = null,
        ?User $user = null,
        string $castMethod = 'online',
        ?string $ipAddress = null
    ): ElectionParticipation {
        if ($candidate->election_id !== $election->id) {
            throw ValidationException::withMessages([
                'candidate_id' => 'Kandidat tidak terdaftar dalam pemilihan ini.',
            ]);
        }

        $resolvedTeacher = $teacher ?: ($user ? $this->resolveAuthenticatedTeacher($user) : null);
        $resolvedUser = $user ?: $resolvedTeacher?->user;
        if (! $resolvedUser && $resolvedTeacher && ! empty($resolvedTeacher->nip)) {
            $resolvedUser = User::where('nip', trim((string) $resolvedTeacher->nip))->first();
        }

        if (! $resolvedTeacher && ! $resolvedUser) {
            throw ValidationException::withMessages([
                'vote' => 'Identitas pemilih GTK tidak ditemukan.',
            ]);
        }

        $lockSuffix = $resolvedTeacher ? 'teacher_'.$resolvedTeacher->id : 'user_'.$resolvedUser->id;
        $lockKey = "election_vote_{$election->id}_{$lockSuffix}";

        return Cache::lock($lockKey, 10)->block(5, function () use ($election, $candidate, $resolvedTeacher, $resolvedUser, $castMethod, $ipAddress) {
            return DB::transaction(function () use ($election, $candidate, $resolvedTeacher, $resolvedUser, $castMethod, $ipAddress) {
                $freshElection = Election::lockForUpdate()->findOrFail($election->id);
                $evaluation = $this->evaluatePtkVoterStatus($freshElection, $resolvedTeacher, $resolvedUser);

                if (! $evaluation['eligible']) {
                    throw ValidationException::withMessages([
                        'vote' => $evaluation['reason'] ?? 'Anda tidak memenuhi syarat untuk mencoblos pada pemilihan ini.',
                    ]);
                }

                $alreadyVoted = ElectionParticipation::where('election_id', $freshElection->id)
                    ->where(function (Builder $q) use ($resolvedTeacher, $resolvedUser) {
                        if ($resolvedTeacher) {
                            $q->orWhere('teacher_id', $resolvedTeacher->id);
                        }
                        if ($resolvedUser) {
                            $q->orWhere('user_id', $resolvedUser->id);
                        }
                    })
                    ->lockForUpdate()
                    ->exists();

                if ($alreadyVoted) {
                    throw ValidationException::withMessages([
                        'vote' => 'Hak pilih Anda sudah tercatat sebelumnya (1 pemilih hanya 1 suara).',
                    ]);
                }

                $now = Carbon::now('Asia/Jakarta');
                $receiptCode = $this->generateUniqueReceiptCode($freshElection->id);

                $resolvedUserId = $resolvedUser?->id;

                $participation = ElectionParticipation::create([
                    'election_id' => $freshElection->id,
                    'voter_type' => 'ptk',
                    'student_id' => null,
                    'teacher_id' => $resolvedTeacher?->id,
                    'user_id' => $resolvedUserId,
                    'cast_method' => $castMethod,
                    'receipt_code' => $receiptCode,
                    'ip_address' => $ipAddress,
                    'voted_at' => $now,
                ]);

                $voterGroup = $this->resolvePtkGroup($resolvedTeacher, $resolvedUser);
                $gender = strtoupper((string) ($resolvedTeacher?->gender ?? ''));
                if (! in_array($gender, ['L', 'P'], true)) {
                    $gender = null;
                }

                ElectionVote::create([
                    'election_id' => $freshElection->id,
                    'candidate_id' => $candidate->id,
                    'voter_group' => $voterGroup,
                    'voter_class_id' => null,
                    'voter_class_level' => null,
                    'voter_gender' => $gender,
                    'cast_method' => $castMethod,
                    'ballot_signature' => $this->signBallot($freshElection->id, $candidate->id, $now),
                    'created_at' => $now,
                ]);

                AuditLog::log(
                    'election_vote_cast',
                    'ElectionParticipation',
                    $participation->id,
                    null,
                    ['election_id' => $freshElection->id, 'voter_type' => 'ptk', 'voter_group' => $voterGroup, 'method' => $castMethod, 'receipt_code' => $receiptCode]
                );

                return $participation;
            });
        });
    }

    /**
     * Menentukan kelompok GTK: kepala_sekolah, tu, atau guru.
     */
    public function resolvePtkGroup(?Teacher $teacher, ?User $user): string
    {
        $position = strtolower((string) ($teacher?->position ?? ''));
        if (($user && $user->hasRole('kepala_sekolah')) || str_contains($position, 'kepala sma') || str_contains($position, 'kepala sekolah')) {
            return 'kepala_sekolah';
        }

        if ($teacher?->employment_type === 'Tenaga Kependidikan'
            || ($user && $user->hasAnyRole([
                'kepala_administrasi', 'tu', 'staff', 'tenaga_administrasi',
                'ta_kesiswaan', 'ta_kepegawaian', 'ta_persuratan', 'ta_sarpras',
                'tu_piket', 'bendahara', 'bendahara_bosp', 'bendahara_bopd', 'bendahara_gaji',
                'operator', 'operator_dapodik', 'pustakawan', 'pengelola_perpustakaan', 'kepala_perpustakaan',
            ]))) {
            return 'tu';
        }

        return 'guru';
    }

    /**
     * Menghitung rekapitulasi, quick count, demografi Siswa + GTK, dan statistik partisipasi per kelas secara akurat.
     *
     * @return array<string, mixed>
     */
    public function getAnalytics(Election $election): array
    {
        $eligibleStudentQuery = $this->eligibleVotersQuery($election);
        $studentDptCount = (clone $eligibleStudentQuery)->count();

        $ptkParticipationsCount = ElectionParticipation::where('election_id', $election->id)
            ->where('voter_type', 'ptk')
            ->count();

        $includesPtk = $election->includesPtk();
        $ptkDptBase = $includesPtk ? $this->eligiblePtkQuery()->count() : 0;
        $ptkDptCount = $includesPtk ? max($ptkDptBase, $ptkParticipationsCount) : 0;

        $dptCount = $studentDptCount + $ptkDptCount;

        $votesCast = ElectionVote::where('election_id', $election->id)->count();
        $participationsCount = ElectionParticipation::where('election_id', $election->id)->count();
        $studentVotedCount = ElectionParticipation::where('election_id', $election->id)
            ->where('voter_type', 'student')
            ->count();

        $integrityVerified = ($votesCast === $participationsCount);
        $remainingVoters = max(0, $dptCount - $participationsCount);
        $turnoutPct = $dptCount > 0 ? round(($participationsCount / $dptCount) * 100, 1) : 0.0;
        $studentTurnoutPct = $studentDptCount > 0 ? round(($studentVotedCount / $studentDptCount) * 100, 1) : 0.0;
        $ptkTurnoutPct = $ptkDptCount > 0 ? round(($ptkParticipationsCount / $ptkDptCount) * 100, 1) : 0.0;

        // Perolehan suara per kandidat
        $voteCountsByCandidate = ElectionVote::where('election_id', $election->id)
            ->selectRaw('candidate_id, COUNT(*) as total')
            ->groupBy('candidate_id')
            ->pluck('total', 'candidate_id');

        $candidates = $election->candidates()->orderBy('candidate_number')->get();
        $maxVotes = $candidates->max(fn (ElectionCandidate $c) => (int) ($voteCountsByCandidate[$c->id] ?? 0)) ?? 0;
        $topLeadersCount = $maxVotes > 0
            ? $candidates->filter(fn (ElectionCandidate $c) => (int) ($voteCountsByCandidate[$c->id] ?? 0) === $maxVotes)->count()
            : 0;
        $isTie = $maxVotes > 0 && $topLeadersCount > 1;

        $candidateStats = $candidates->map(function (ElectionCandidate $candidate) use ($voteCountsByCandidate, $votesCast, $maxVotes, $isTie) {
            $count = (int) ($voteCountsByCandidate[$candidate->id] ?? 0);
            $pct = $votesCast > 0 ? round(($count / $votesCast) * 100, 1) : 0.0;

            return [
                'id' => $candidate->id,
                'number' => $candidate->candidate_number,
                'formatted_number' => $candidate->formatted_number,
                'primary_name' => $candidate->primary_name,
                'primary_class' => $candidate->primary_class,
                'secondary_name' => $candidate->secondary_name,
                'secondary_class' => $candidate->secondary_class,
                'display_name' => $candidate->display_name,
                'photo_url' => $candidate->photo_url,
                'tagline' => $candidate->tagline,
                'votes' => $count,
                'percentage' => $pct,
                'is_leading' => $maxVotes > 0 && $count === $maxVotes,
                'is_sole_leader' => ! $isTie && $maxVotes > 0 && $count === $maxVotes,
            ];
        })->values();

        $rankedCandidates = $candidateStats->sortByDesc('votes')->values();

        // Breakdown DPT siswa per kelas
        $eligibleByClass = (clone $eligibleStudentQuery)
            ->selectRaw('class_id, COUNT(*) as total')
            ->groupBy('class_id')
            ->pluck('total', 'class_id');

        $votedByClass = ElectionParticipation::query()
            ->join('students', 'election_participations.student_id', '=', 'students.id')
            ->where('election_participations.election_id', $election->id)
            ->where('election_participations.voter_type', 'student')
            ->selectRaw('students.class_id, COUNT(*) as total')
            ->groupBy('students.class_id')
            ->pluck('total', 'students.class_id');

        $classes = SchoolClass::orderBy('id')->get();
        $classBreakdown = [];
        foreach ($classes as $schoolClass) {
            $classDpt = (int) ($eligibleByClass[$schoolClass->id] ?? 0);
            $classVoted = (int) ($votedByClass[$schoolClass->id] ?? 0);
            if ($classDpt === 0 && $classVoted === 0) {
                continue;
            }
            $classBreakdown[] = [
                'class_id' => $schoolClass->id,
                'class_name' => $schoolClass->name,
                'grade' => $schoolClass->grade,
                'dpt' => $classDpt,
                'voted' => $classVoted,
                'remaining' => max(0, $classDpt - $classVoted),
                'turnout_pct' => $classDpt > 0 ? round(($classVoted / $classDpt) * 100, 1) : 0.0,
            ];
        }

        $levelBreakdown = [];
        foreach (['X', 'XI', 'XII'] as $grade) {
            $gradeRows = collect($classBreakdown)->where('grade', $grade);
            $lvlDpt = $gradeRows->sum('dpt');
            $lvlVoted = $gradeRows->sum('voted');
            $levelBreakdown[$grade] = [
                'grade' => $grade,
                'dpt' => $lvlDpt,
                'voted' => $lvlVoted,
                'remaining' => max(0, $lvlDpt - $lvlVoted),
                'turnout_pct' => $lvlDpt > 0 ? round(($lvlVoted / $lvlDpt) * 100, 1) : 0.0,
            ];
        }

        $genderCounts = ElectionVote::where('election_id', $election->id)
            ->selectRaw('voter_gender, COUNT(*) as total')
            ->groupBy('voter_gender')
            ->pluck('total', 'voter_gender');

        $groupCounts = ElectionVote::where('election_id', $election->id)
            ->selectRaw('voter_group, COUNT(*) as total')
            ->groupBy('voter_group')
            ->pluck('total', 'voter_group');

        $methodCounts = ElectionParticipation::where('election_id', $election->id)
            ->selectRaw('cast_method, COUNT(*) as total')
            ->groupBy('cast_method')
            ->pluck('total', 'cast_method');

        return [
            'include_ptk' => $includesPtk,
            'dpt_count' => $dptCount,
            'student_dpt_count' => $studentDptCount,
            'ptk_dpt_count' => $ptkDptCount,
            'votes_cast' => $votesCast,
            'participations_count' => $participationsCount,
            'student_voted_count' => $studentVotedCount,
            'ptk_voted_count' => $ptkParticipationsCount,
            'student_turnout_pct' => $studentTurnoutPct,
            'ptk_turnout_pct' => $ptkTurnoutPct,
            'remaining_voters' => $remainingVoters,
            'turnout_pct' => $turnoutPct,
            'integrity_verified' => $integrityVerified,
            'is_tie' => $isTie,
            'max_votes' => $maxVotes,
            'candidates' => $candidateStats->all(),
            'ranked_candidates' => $rankedCandidates->all(),
            'class_breakdown' => $classBreakdown,
            'level_breakdown' => $levelBreakdown,
            'gender_breakdown' => [
                'L' => (int) ($genderCounts['L'] ?? 0),
                'P' => (int) ($genderCounts['P'] ?? 0),
            ],
            'voter_group_breakdown' => [
                'siswa' => (int) ($groupCounts['siswa'] ?? 0),
                'kepala_sekolah' => (int) ($groupCounts['kepala_sekolah'] ?? 0),
                'guru' => (int) ($groupCounts['guru'] ?? 0),
                'tu' => (int) ($groupCounts['tu'] ?? 0),
            ],
            'method_breakdown' => [
                'online' => (int) ($methodCounts['online'] ?? 0),
                'booth_rfid' => (int) ($methodCounts['booth_rfid'] ?? 0),
                'booth_nisn' => (int) ($methodCounts['booth_nisn'] ?? 0),
                'booth_nip' => (int) ($methodCounts['booth_nip'] ?? 0),
            ],
            'updated_at' => Carbon::now('Asia/Jakarta')->format('H:i:s').' WIB',
        ];
    }

    /**
     * Mencari siswa dari input kartu RFID / NISN / NIS / QR Token untuk Mode Bilik TPS.
     */
    public function resolveStudentFromBoothIdentifier(string $identifier): ?Student
    {
        $clean = trim($identifier);
        if ($clean === '') {
            return null;
        }

        return Student::with(['schoolClass', 'extracurriculars'])
            ->where('is_active', true)
            ->where(function (Builder $q) use ($clean) {
                $q->where('rfid_uid', $clean)
                    ->orWhere('nisn', $clean)
                    ->orWhere('nis', $clean)
                    ->orWhere('qr_code_token', $clean);
            })
            ->first();
    }

    /**
     * Mencari pemilih (Siswa via NISN/NIS/RFID atau Kepala Sekolah/Guru/TU via NIP) untuk Bilik Suara Publik.
     *
     * @return array{type: string, student?: Student, teacher?: Teacher, user?: ?User}|null
     */
    public function resolveAnyBoothVoter(string $identifier): ?array
    {
        $clean = trim($identifier);
        if ($clean === '') {
            return null;
        }

        $student = $this->resolveStudentFromBoothIdentifier($clean);
        if ($student) {
            return [
                'type' => 'student',
                'student' => $student,
            ];
        }

        $teacher = Teacher::with('user')
            ->where('is_active', true)
            ->whereIn('employment_type', ['Guru', 'Tenaga Kependidikan'])
            ->where(function (Builder $q) use ($clean) {
                $q->where('nip', $clean)
                    ->orWhere('nik', $clean)
                    ->orWhere('nuptk', $clean);
            })
            ->first();

        if ($teacher) {
            return [
                'type' => 'ptk',
                'teacher' => $teacher,
                'user' => $teacher->user,
            ];
        }

        return null;
    }

    /**
     * Evaluasi otorisasi pengelolaan pemilihan oleh user (Admin/Kesiswaan vs Pembina Ekstra).
     */
    public function canUserManageElection(User $user, ?Election $election = null): bool
    {
        if ($user->hasAnyRole(['super_admin', 'admin', 'kepala_sekolah', 'wakasek_kesiswaan', 'kesiswaan', 'ta_kesiswaan'])
            || in_array($user->role, ['super_admin', 'admin', 'kepala_sekolah', 'wakasek_kesiswaan', 'kesiswaan', 'ta_kesiswaan'], true)) {
            return true;
        }

        if ($user->hasRole('pembina_ekstra') || $user->role === 'pembina_ekstra') {
            if (! $election) {
                return true;
            }

            if ($election->category !== Election::CATEGORY_EXTRACURRICULAR || ! $election->extracurricular_id) {
                return false;
            }

            $teacher = $user->teacher;
            if (! $teacher) {
                return false;
            }

            return Extracurricular::where('id', $election->extracurricular_id)
                ->where(function (Builder $q) use ($teacher) {
                    $q->where('teacher_id', $teacher->id)
                        ->orWhereHas('teachers', fn (Builder $tq) => $tq->where('teachers.id', $teacher->id));
                })
                ->exists();
        }

        return false;
    }

    /**
     * Sinkronisasi pemenang pemilihan Ketua Ekstrakurikuler ke jabatan Ketua di keanggotaan ekstrakurikuler.
     */
    public function finalizeAndSyncWinner(Election $election): ?ElectionCandidate
    {
        $analytics = $this->getAnalytics($election);

        if ($analytics['votes_cast'] <= 0 || $analytics['is_tie']) {
            return null;
        }

        $top = collect($analytics['ranked_candidates'])->first();
        if (! $top) {
            return null;
        }

        $winner = ElectionCandidate::find($top['id']);
        if (! $winner) {
            return null;
        }

        $election->winner_candidate_id = $winner->id;
        $election->save();

        if ($election->category === Election::CATEGORY_EXTRACURRICULAR
            && $election->extracurricular_id
            && $winner->primary_student_id) {
            DB::table('extracurricular_student')
                ->where('extracurricular_id', $election->extracurricular_id)
                ->where('role', 'Ketua')
                ->update(['role' => 'Anggota', 'updated_at' => now()]);

            DB::table('extracurricular_student')->updateOrInsert(
                [
                    'extracurricular_id' => $election->extracurricular_id,
                    'student_id' => $winner->primary_student_id,
                ],
                [
                    'role' => 'Ketua',
                    'joined_at' => now()->toDateString(),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        return $winner;
    }

    /**
     * Buat agenda pemilihan cepat (OSIS, MPK, dan seluruh Ekstrakurikuler aktif).
     *
     * @return array<string, int>
     */
    public function createStarterPack(?User $actor = null, bool $includeAllExtracurriculars = false): array
    {
        $created = 0;
        $activeYear = AcademicYear::active();
        $period = $activeYear?->name ?: '2026/2027';

        $presets = [
            [
                'slug' => 'pemilihan-ketua-osis-'.$period,
                'title' => "Pemilihan Ketua & Wakil Ketua OSIS Periode {$period}",
                'category' => Election::CATEGORY_OSIS,
                'extracurricular_id' => null,
                'voter_scope' => Election::SCOPE_ALL_SCHOOL,
                'include_ptk' => true,
                'description' => 'Pemilihan Raya Ketua dan Wakil Ketua OSIS SMA Negeri 1 Lengkong oleh seluruh peserta didik aktif, Kepala Sekolah, Dewan Guru, dan Staf TU.',
            ],
            [
                'slug' => 'pemilihan-ketua-mpk-'.$period,
                'title' => "Pemilihan Ketua Umum MPK Periode {$period}",
                'category' => Election::CATEGORY_MPK,
                'extracurricular_id' => null,
                'voter_scope' => Election::SCOPE_ALL_SCHOOL,
                'include_ptk' => true,
                'description' => 'Pemilihan Ketua Umum Majelis Perwakilan Kelas (MPK) SMA Negeri 1 Lengkong periode '.$period.' dengan partisipasi siswa, Kepala Sekolah, Guru & TU.',
            ],
        ];

        $extras = $includeAllExtracurriculars
            ? Extracurricular::where('is_active', true)->orderBy('name')->get()
            : Extracurricular::where('is_active', true)->orderBy('id')->limit(1)->get();

        foreach ($extras as $extra) {
            $presets[] = [
                'slug' => Str::slug("pemilihan-ketua-{$extra->name}-{$period}"),
                'title' => "Pemilihan Ketua {$extra->name} Periode {$period}",
                'category' => Election::CATEGORY_EXTRACURRICULAR,
                'extracurricular_id' => $extra->id,
                'voter_scope' => Election::SCOPE_EXTRACURRICULAR_MEMBERS,
                'include_ptk' => false,
                'description' => "Pemilihan Ketua Ekstrakurikuler {$extra->name} khusus oleh anggota aktif terdaftar.",
            ];
        }

        foreach ($presets as $preset) {
            $exists = Election::where('slug', $preset['slug'])->exists();
            if ($exists) {
                continue;
            }

            Election::create([
                'title' => $preset['title'],
                'slug' => $preset['slug'],
                'category' => $preset['category'],
                'extracurricular_id' => $preset['extracurricular_id'],
                'academic_year_id' => $activeYear?->id,
                'period_label' => $period,
                'description' => $preset['description'],
                'status' => Election::STATUS_DRAFT,
                'voter_scope' => $preset['voter_scope'],
                'include_ptk' => $preset['include_ptk'],
                'allow_public_quick_count' => true,
                'enable_booth_mode' => true,
                'created_by' => $actor?->id,
            ]);
            $created++;
        }

        return ['created' => $created];
    }

    protected function signBallot(int $electionId, int $candidateId, Carbon $now): string
    {
        $secretKey = (string) (config('app.key') ?: 'sis-sma1le-election-secret');
        $payload = implode('|', [
            $electionId,
            $candidateId,
            $now->toIso8601String(),
            Str::uuid()->toString(),
        ]);

        return hash_hmac('sha256', $payload, $secretKey);
    }

    /**
     * Generate kode struk bukti partisipasi unik.
     */
    protected function generateUniqueReceiptCode(int $electionId): string
    {
        do {
            $code = 'VOTE-'.str_pad((string) $electionId, 2, '0', STR_PAD_LEFT).'-'.strtoupper(Str::random(6));
        } while (ElectionParticipation::where('receipt_code', $code)->exists());

        return $code;
    }
}
