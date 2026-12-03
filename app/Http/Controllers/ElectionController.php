<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAdditionalVoterRequest;
use App\Http\Requests\StoreElectionCandidateRequest;
use App\Http\Requests\StoreElectionRequest;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Election;
use App\Models\ElectionAdditionalVoter;
use App\Models\ElectionCandidate;
use App\Models\ElectionParticipation;
use App\Models\Extracurricular;
use App\Models\SchoolClass;
use App\Models\SchoolIdentity;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\ElectionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ElectionController extends Controller
{
    public function __construct(
        protected ElectionService $electionService
    ) {}

    /**
     * Halaman Utama Portal E-Voting Kesiswaan (OSIS, MPK & Ketua Ekstrakurikuler).
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $categoryFilter = $request->query('category', 'all');
        $statusFilter = $request->query('status', 'all');

        $query = Election::with([
            'extracurricular.teacher',
            'extracurricular.teachers',
            'winnerCandidate',
            'candidates' => fn ($q) => $q->orderBy('candidate_number'),
        ])
            ->withCount(['candidates', 'participations', 'votes'])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 WHEN status = 'paused' THEN 1 WHEN status = 'draft' THEN 2 ELSE 3 END")
            ->latest('id');

        if (in_array($categoryFilter, [Election::CATEGORY_OSIS, Election::CATEGORY_MPK, Election::CATEGORY_EXTRACURRICULAR], true)) {
            $query->where('category', $categoryFilter);
        }

        if (in_array($statusFilter, [Election::STATUS_DRAFT, Election::STATUS_ACTIVE, Election::STATUS_PAUSED, Election::STATUS_CLOSED], true)) {
            $query->where('status', $statusFilter);
        }

        $elections = $query->get();

        // Hitung DPT & status pemilih (Siswa maupun Kepala Sekolah / Guru / TU)
        $student = $user ? $this->electionService->resolveAuthenticatedStudent($user) : null;
        $isPtkVoter = $user && ! $student && $this->electionService->isUserEligibleAsPtk($user);
        $teacher = $isPtkVoter ? $this->electionService->resolveAuthenticatedTeacher($user) : null;

        $studentExtraIds = $student
            ? $student->extracurriculars()->pluck('extracurriculars.id')->all()
            : [];

        $votedMap = [];
        if ($student) {
            $votedMap = ElectionParticipation::where('student_id', $student->id)
                ->get()
                ->keyBy('election_id')
                ->all();
        } elseif ($isPtkVoter) {
            $votedMap = ElectionParticipation::where(function ($q) use ($teacher, $user) {
                if ($teacher) {
                    $q->orWhere('teacher_id', $teacher->id);
                }
                if ($user) {
                    $q->orWhere('user_id', $user->id);
                }
            })
                ->get()
                ->keyBy('election_id')
                ->all();
        }

        $pendingStudentBallots = 0;
        $ptkDptBase = $this->electionService->eligiblePtkQuery()->count();

        $elections->each(function (Election $election) use ($student, $isPtkVoter, $studentExtraIds, $votedMap, $ptkDptBase, &$pendingStudentBallots) {
            $studentDpt = $this->electionService->eligibleVotersQuery($election)->count();
            $ptkDpt = $election->includesPtk() ? $ptkDptBase : 0;
            $dptCount = $studentDpt + $ptkDpt;

            $election->setAttribute('dpt_count', $dptCount);
            $election->setAttribute('student_dpt_count', $studentDpt);
            $election->setAttribute('ptk_dpt_count', $ptkDpt);
            $election->setAttribute(
                'turnout_pct',
                $dptCount > 0 ? round(($election->participations_count / $dptCount) * 100, 1) : 0.0
            );

            if ($student || $isPtkVoter) {
                $hasVoted = isset($votedMap[$election->id]);
                $participation = $votedMap[$election->id] ?? null;

                if ($student) {
                    $inScope = match ($election->voter_scope) {
                        Election::SCOPE_EXTRACURRICULAR_MEMBERS => $election->extracurricular_id && in_array($election->extracurricular_id, $studentExtraIds, true),
                        Election::SCOPE_GRADE_X => strtoupper((string) ($student->schoolClass?->grade ?? $student->current_class_level)) === 'X',
                        Election::SCOPE_GRADE_XI => strtoupper((string) ($student->schoolClass?->grade ?? $student->current_class_level)) === 'XI',
                        Election::SCOPE_GRADE_XII => strtoupper((string) ($student->schoolClass?->grade ?? $student->current_class_level)) === 'XII',
                        default => true,
                    };
                } else {
                    $inScope = $election->includesPtk();
                }

                $canVoteNow = ! $hasVoted && $inScope && $election->isVotingOpen() && $election->candidates_count > 0;
                if ($canVoteNow) {
                    $pendingStudentBallots++;
                }

                $election->setAttribute('student_has_voted', $hasVoted);
                $election->setAttribute('student_participation', $participation);
                $election->setAttribute('student_in_scope', $inScope);
                $election->setAttribute('student_can_vote_now', $canVoteNow);
            }
        });

        $canManageAny = $user ? $this->electionService->canUserManageElection($user) : false;
        $isFullManager = $user && (
            $user->hasAnyRole(['super_admin', 'admin', 'kepala_sekolah', 'wakasek_kesiswaan', 'kesiswaan', 'ta_kesiswaan'])
            || in_array($user->role, ['super_admin', 'admin', 'kepala_sekolah', 'wakasek_kesiswaan', 'kesiswaan', 'ta_kesiswaan'], true)
        );

        $extracurricularsQuery = Extracurricular::with(['teacher', 'teachers'])
            ->withCount(['students' => fn ($sq) => $sq->where('students.is_active', true)])
            ->where('is_active', true)
            ->orderBy('name');
        if ($user && ! $isFullManager && $user->hasRole('pembina_ekstra') && $user->teacher) {
            $teacherId = $user->teacher->id;
            $extracurricularsQuery->where(function ($q) use ($teacherId) {
                $q->where('teacher_id', $teacherId)
                    ->orWhereHas('teachers', fn ($tq) => $tq->where('teachers.id', $teacherId));
            });
        }
        $extracurriculars = $extracurricularsQuery->get();
        $extraCategories = $extracurriculars->pluck('category')->filter()->unique()->sort()->values();
        $extracurricularsJson = $extracurriculars->map(fn (Extracurricular $ex) => [
            'id' => (string) $ex->id,
            'name' => $ex->name,
            'category' => $ex->category ?? 'Umum',
            'teacher_names' => $ex->teacher_names,
            'members_count' => (int) ($ex->students_count ?? 0),
        ])->values()->all();

        $allStats = [
            'total_elections' => Election::count(),
            'active_elections' => Election::where('status', Election::STATUS_ACTIVE)->count(),
            'osis_count' => Election::where('category', Election::CATEGORY_OSIS)->count(),
            'mpk_count' => Election::where('category', Election::CATEGORY_MPK)->count(),
            'ekstra_count' => Election::where('category', Election::CATEGORY_EXTRACURRICULAR)->count(),
            'total_votes_cast' => ElectionParticipation::count(),
            'total_dpt_school' => Student::where('is_active', true)->count(),
            'total_ptk_dpt' => $ptkDptBase,
        ];

        $activeMonitorElection = $elections->firstWhere('status', Election::STATUS_ACTIVE) ?? $elections->first();
        $shouldAutoOpenCreate = $canManageAny && $request->boolean('create');
        $preselectedExtraId = $request->query('extracurricular_id') ? (string) $request->query('extracurricular_id') : '';

        return view('elections.index', compact(
            'elections',
            'categoryFilter',
            'statusFilter',
            'canManageAny',
            'isFullManager',
            'extracurriculars',
            'extraCategories',
            'extracurricularsJson',
            'allStats',
            'student',
            'isPtkVoter',
            'teacher',
            'pendingStudentBallots',
            'activeMonitorElection',
            'shouldAutoOpenCreate',
            'preselectedExtraId'
        ));
    }

    /**
     * Buat agenda pemilihan baru.
     */
    public function store(StoreElectionRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $data = $request->validated();

        // Pembina ekstra (non-admin/kesiswaan) hanya bisa membuat pemilihan untuk ekstrakurikuler binaannya
        $isFullManager = $user->hasAnyRole(['super_admin', 'admin', 'kepala_sekolah', 'wakasek_kesiswaan', 'kesiswaan', 'ta_kesiswaan'])
            || in_array($user->role, ['super_admin', 'admin', 'kepala_sekolah', 'wakasek_kesiswaan', 'kesiswaan', 'ta_kesiswaan'], true);

        if (! $isFullManager) {
            if ($data['category'] !== Election::CATEGORY_EXTRACURRICULAR) {
                abort(403, 'Pembina Ekstrakurikuler hanya dapat mengelola pemilihan Ketua Ekstrakurikuler.');
            }
            $teacher = $user->teacher;
            $isSupervised = $teacher && Extracurricular::where('id', $data['extracurricular_id'] ?? 0)
                ->where(function ($q) use ($teacher) {
                    $q->where('teacher_id', $teacher->id)
                        ->orWhereHas('teachers', fn ($tq) => $tq->where('teachers.id', $teacher->id));
                })
                ->exists();
            if (! $isSupervised) {
                abort(403, 'Anda hanya dapat membuat pemilihan untuk ekstrakurikuler yang Anda bina.');
            }
        }

        if ($data['category'] !== Election::CATEGORY_EXTRACURRICULAR) {
            $data['extracurricular_id'] = null;
        }

        $activeYear = AcademicYear::active();

        $includePtk = $data['voter_scope'] === Election::SCOPE_ALL_SCHOOL
            ? true
            : $request->boolean('include_ptk', $data['category'] !== Election::CATEGORY_EXTRACURRICULAR);

        $election = Election::create([
            'title' => $data['title'],
            'category' => $data['category'],
            'extracurricular_id' => $data['extracurricular_id'] ?? null,
            'academic_year_id' => $activeYear?->id,
            'period_label' => $data['period_label'],
            'description' => $data['description'] ?? null,
            'voter_scope' => $data['voter_scope'],
            'include_ptk' => $includePtk,
            'status' => $data['status'] ?? Election::STATUS_DRAFT,
            'allow_public_quick_count' => $request->boolean('allow_public_quick_count', true),
            'enable_booth_mode' => $request->boolean('enable_booth_mode', true),
            'starts_at' => ! empty($data['starts_at']) ? Carbon::parse($data['starts_at'], 'Asia/Jakarta') : null,
            'ends_at' => ! empty($data['ends_at']) ? Carbon::parse($data['ends_at'], 'Asia/Jakarta') : null,
            'created_by' => $user->id,
        ]);

        AuditLog::log('create', 'Election', $election->id, null, $election->toArray());

        return redirect()
            ->route('elections.show', ['election' => $election, 'tab' => 'candidates'])
            ->with('success', "Pemilihan '{$election->title}' berhasil dibuat. Silakan tambahkan daftar kandidat/paslon.");
    }

    /**
     * Buat cepat paket template pemilihan (OSIS, MPK, dan Ekstrakurikuler).
     */
    public function generateStarterPack(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $isFullManager = $user && (
            $user->hasAnyRole(['super_admin', 'admin', 'kepala_sekolah', 'wakasek_kesiswaan', 'kesiswaan', 'ta_kesiswaan'])
            || in_array($user->role, ['super_admin', 'admin', 'kepala_sekolah', 'wakasek_kesiswaan', 'kesiswaan', 'ta_kesiswaan'], true)
        );

        if (! $isFullManager) {
            abort(403, 'Hanya Admin / Kesiswaan / Kepala Sekolah yang dapat membuat paket pemilihan massal.');
        }

        $includeAllExtras = $request->boolean('include_all_extras', false);
        $result = $this->electionService->createStarterPack($user, $includeAllExtras);

        if ($result['created'] === 0) {
            return redirect()->route('elections.index')->with('success', 'Seluruh template pemilihan periode aktif sudah tersedia.');
        }

        return redirect()->route('elections.index')->with('success', "Berhasil menyiapkan {$result['created']} agenda pemilihan (status Draf Persiapan).");
    }

    /**
     * Detail Pemilihan: Bilik Pencoblosan, Live Quick Count, Kelola Kandidat, DPT & Pengaturan.
     */
    public function show(Election $election, Request $request): View
    {
        $user = Auth::user();
        $election->load([
            'extracurricular.teacher',
            'winnerCandidate',
            'candidates' => fn ($q) => $q->with(['primaryStudent.schoolClass', 'secondaryStudent.schoolClass'])->orderBy('candidate_number'),
        ]);

        $canManage = $user ? $this->electionService->canUserManageElection($user, $election) : false;
        $analytics = $this->electionService->getAnalytics($election);
        $canViewQuickCount = $canManage || $election->allow_public_quick_count || $election->status === Election::STATUS_CLOSED;

        $student = $user ? $this->electionService->resolveAuthenticatedStudent($user) : null;
        $isPtkVoter = $user && ! $student && $this->electionService->isUserEligibleAsPtk($user);
        $voterStatus = $user
            ? $this->electionService->evaluateUserVoterStatus($election, $user)
            : [
                'eligible' => false,
                'has_voted' => false,
                'reason' => 'Silakan masuk terlebih dahulu atau gunakan Mode Bilik Suara Publik.',
                'participation' => null,
                'voter_type' => null,
            ];

        $defaultTab = $canManage && $election->status === Election::STATUS_DRAFT && $election->candidates->isEmpty()
            ? 'candidates'
            : ($voterStatus['eligible'] ? 'ballot' : ($canViewQuickCount ? 'quickcount' : 'ballot'));

        $activeTab = $request->query('tab', $defaultTab);

        // Data tambahan khusus Pengelola (Kandidat Picker & DPT)
        $studentsForPicker = collect();
        $extraMemberIds = [];
        $extracurricularsForSettings = collect();
        $dptStudents = null;
        $dptParticipations = collect();
        $dptParticipationsByUser = collect();
        $dptTeachers = collect();
        $ptkParticipationsByTeacher = collect();
        $ptkParticipationsByUser = collect();
        $additionalVoters = collect();
        $classes = collect();
        $dptSearch = trim((string) $request->query('dpt_search', ''));
        $dptClassId = $request->query('dpt_class_id');
        $dptStatusFilter = $request->query('dpt_status', 'all');

        if ($canManage) {
            if ($election->extracurricular_id && $election->extracurricular) {
                $extraMemberIds = $election->extracurricular
                    ->students()
                    ->where('students.is_active', true)
                    ->pluck('students.id')
                    ->all();
            }

            $extracurricularsForSettings = Extracurricular::withCount(['students' => fn ($sq) => $sq->where('students.is_active', true)])
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            $studentsForPicker = Student::with('schoolClass:id,name')
                ->where('is_active', true)
                ->select('id', 'name', 'nis', 'nisn', 'class_id', 'current_rombel', 'gender')
                ->orderBy('name')
                ->get();

            $classes = SchoolClass::orderBy('id')->get(['id', 'name', 'grade']);

            $dptQuery = $this->electionService->eligibleVotersQuery($election)->with('schoolClass:id,name');

            if ($dptSearch !== '') {
                $dptQuery->where(function ($q) use ($dptSearch) {
                    $q->where('name', 'like', "%{$dptSearch}%")
                        ->orWhere('nisn', 'like', "%{$dptSearch}%")
                        ->orWhere('nis', 'like', "%{$dptSearch}%");
                });
            }

            if ($dptClassId) {
                $dptQuery->where('class_id', $dptClassId);
            }

            if ($dptStatusFilter === 'voted') {
                $dptQuery->whereIn('id', ElectionParticipation::where('election_id', $election->id)->whereNotNull('student_id')->select('student_id'));
            } elseif ($dptStatusFilter === 'not_voted') {
                $dptQuery->whereNotIn('id', ElectionParticipation::where('election_id', $election->id)->whereNotNull('student_id')->select('student_id'));
            }

            $dptStudents = $dptQuery->orderBy('class_id')->orderBy('name')->paginate(25)->withQueryString();

            $studentParticipations = ElectionParticipation::where('election_id', $election->id)
                ->where('voter_type', 'student')
                ->get();
            $dptParticipations = $studentParticipations->whereNotNull('student_id')->keyBy('student_id');
            $dptParticipationsByUser = $studentParticipations->whereNotNull('user_id')->keyBy('user_id');

            if ($election->includesPtk()) {
                $ptkParts = ElectionParticipation::where('election_id', $election->id)
                    ->where('voter_type', 'ptk')
                    ->get();
                $ptkParticipationsByTeacher = $ptkParts->whereNotNull('teacher_id')->keyBy('teacher_id');
                $ptkParticipationsByUser = $ptkParts->whereNotNull('user_id')->keyBy('user_id');

                $ptkQuery = $this->electionService->eligiblePtkQuery()->with('user:id,name,nip');
                if ($dptSearch !== '') {
                    $ptkQuery->where(function ($q) use ($dptSearch) {
                        $q->where('name', 'like', "%{$dptSearch}%")
                            ->orWhere('nip', 'like', "%{$dptSearch}%")
                            ->orWhere('position', 'like', "%{$dptSearch}%");
                    });
                }

                $dptTeachers = $ptkQuery->orderBy('employment_type')->orderBy('name')->get();
                if ($dptStatusFilter === 'voted') {
                    $dptTeachers = $dptTeachers->filter(fn (Teacher $t) => $ptkParticipationsByTeacher->has($t->id) || ($t->user_id && $ptkParticipationsByUser->has($t->user_id)))->values();
                } elseif ($dptStatusFilter === 'not_voted') {
                    $dptTeachers = $dptTeachers->filter(fn (Teacher $t) => ! $ptkParticipationsByTeacher->has($t->id) && ! ($t->user_id && $ptkParticipationsByUser->has($t->user_id)))->values();
                }
            }

            $additionalVoters = $election->additionalVoters()
                ->with(['participation', 'registrar:id,name'])
                ->latest('id')
                ->get();
        }

        $nextCandidateNumber = ((int) $election->candidates->max('candidate_number')) + 1;

        return view('elections.show', compact(
            'election',
            'canManage',
            'analytics',
            'canViewQuickCount',
            'student',
            'isPtkVoter',
            'voterStatus',
            'activeTab',
            'studentsForPicker',
            'extraMemberIds',
            'extracurricularsForSettings',
            'dptStudents',
            'dptParticipations',
            'dptParticipationsByUser',
            'dptTeachers',
            'ptkParticipationsByTeacher',
            'ptkParticipationsByUser',
            'additionalVoters',
            'classes',
            'dptSearch',
            'dptClassId',
            'dptStatusFilter',
            'nextCandidateNumber'
        ));
    }

    /**
     * Endpoint JSON Live Quick Count & Partisipasi untuk polling real-time (setiap 5 detik).
     */
    public function liveData(Election $election): JsonResponse
    {
        $user = Auth::user();
        $canManage = $user ? $this->electionService->canUserManageElection($user, $election) : false;
        $canViewQuickCount = $canManage || $election->allow_public_quick_count || $election->status === Election::STATUS_CLOSED;

        $analytics = $this->electionService->getAnalytics($election);

        if (! $canViewQuickCount) {
            // Mode Blind Voting: tampilkan statistik partisipasi saja, sembunyikan perolehan suara kandidat
            return response()->json([
                'public_hidden' => true,
                'effective_state' => $election->getEffectiveState(),
                'status_label' => $election->status_label,
                'dpt_count' => $analytics['dpt_count'],
                'participations_count' => $analytics['participations_count'],
                'remaining_voters' => $analytics['remaining_voters'],
                'turnout_pct' => $analytics['turnout_pct'],
                'class_breakdown' => $analytics['class_breakdown'],
                'level_breakdown' => $analytics['level_breakdown'],
                'updated_at' => $analytics['updated_at'],
            ]);
        }

        return response()->json(array_merge($analytics, [
            'public_hidden' => false,
            'effective_state' => $election->getEffectiveState(),
            'status_label' => $election->status_label,
        ]));
    }

    /**
     * Perbarui informasi & pengaturan pemilihan.
     */
    public function update(Request $request, Election $election): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->electionService->canUserManageElection($user, $election)) {
            abort(403, 'Anda tidak berwenang mengubah pengaturan pemilihan ini.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['nullable', Rule::in([
                Election::CATEGORY_OSIS,
                Election::CATEGORY_MPK,
                Election::CATEGORY_EXTRACURRICULAR,
            ])],
            'extracurricular_id' => [
                'nullable',
                'integer',
                'exists:extracurriculars,id',
                Rule::requiredIf(fn () => ($request->input('category', $election->category)) === Election::CATEGORY_EXTRACURRICULAR),
            ],
            'period_label' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
            'voter_scope' => ['required', Rule::in(Election::validVoterScopes())],
            'status' => ['nullable', Rule::in([
                Election::STATUS_DRAFT,
                Election::STATUS_ACTIVE,
                Election::STATUS_PAUSED,
                Election::STATUS_CLOSED,
            ])],
            'allow_public_quick_count' => ['nullable', 'boolean'],
            'enable_booth_mode' => ['nullable', 'boolean'],
            'include_ptk' => ['nullable', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $newCategory = $validated['category'] ?? $election->category;
        $isFullManager = $user->hasAnyRole(['super_admin', 'admin', 'kepala_sekolah', 'wakasek_kesiswaan', 'kesiswaan', 'ta_kesiswaan'])
            || in_array($user->role, ['super_admin', 'admin', 'kepala_sekolah', 'wakasek_kesiswaan', 'kesiswaan', 'ta_kesiswaan'], true);

        if (! $isFullManager && $newCategory !== Election::CATEGORY_EXTRACURRICULAR) {
            abort(403, 'Pembina Ekstrakurikuler hanya dapat mengelola pemilihan Ketua Ekstrakurikuler.');
        }

        $newStatus = $validated['status'] ?? $election->status;
        if ($newStatus === Election::STATUS_ACTIVE && $election->candidates()->count() === 0) {
            $redirectRoute = $request->input('redirect_to') === 'index'
                ? route('elections.index')
                : route('elections.show', ['election' => $election, 'tab' => 'candidates']);

            return redirect($redirectRoute)
                ->with('error', 'Tambahkan minimal 1 kandidat/paslon sebelum mengaktifkan pemungutan suara.');
        }

        $extraId = $newCategory === Election::CATEGORY_EXTRACURRICULAR
            ? ($validated['extracurricular_id'] ?? $election->extracurricular_id)
            : null;

        $includePtk = $validated['voter_scope'] === Election::SCOPE_ALL_SCHOOL
            ? true
            : $request->boolean('include_ptk');

        $election->update([
            'title' => $validated['title'],
            'category' => $newCategory,
            'extracurricular_id' => $extraId,
            'period_label' => $validated['period_label'],
            'description' => $validated['description'] ?? null,
            'voter_scope' => $validated['voter_scope'],
            'include_ptk' => $includePtk,
            'status' => $newStatus,
            'allow_public_quick_count' => $request->boolean('allow_public_quick_count'),
            'enable_booth_mode' => $request->boolean('enable_booth_mode'),
            'starts_at' => ! empty($validated['starts_at']) ? Carbon::parse($validated['starts_at'], 'Asia/Jakarta') : null,
            'ends_at' => ! empty($validated['ends_at']) ? Carbon::parse($validated['ends_at'], 'Asia/Jakarta') : null,
        ]);

        if ($newStatus === Election::STATUS_CLOSED) {
            $this->electionService->finalizeAndSyncWinner($election);
        }

        if ($request->input('redirect_to') === 'index') {
            return redirect()
                ->route('elections.index')
                ->with('success', "Pemilihan '{$election->title}' berhasil diperbarui.");
        }

        return redirect()
            ->route('elections.show', ['election' => $election, 'tab' => 'settings'])
            ->with('success', 'Pengaturan pemilihan berhasil diperbarui.');
    }

    /**
     * Ubah status pemilihan (Draf / Buka Voting / Jeda / Tutup Resmi).
     */
    public function updateStatus(Request $request, Election $election): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->electionService->canUserManageElection($user, $election)) {
            abort(403, 'Anda tidak berwenang mengubah status pemilihan ini.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                Election::STATUS_DRAFT,
                Election::STATUS_ACTIVE,
                Election::STATUS_PAUSED,
                Election::STATUS_CLOSED,
            ])],
        ]);

        $newStatus = $validated['status'];

        if ($newStatus === Election::STATUS_ACTIVE && $election->candidates()->count() === 0) {
            return redirect()
                ->route('elections.show', ['election' => $election, 'tab' => 'candidates'])
                ->with('error', 'Tambahkan minimal 1 (atau 2) kandidat/paslon sebelum membuka pemungutan suara.');
        }

        $oldStatus = $election->status;
        $election->status = $newStatus;

        if ($newStatus === Election::STATUS_ACTIVE && ! $election->starts_at) {
            $election->starts_at = Carbon::now('Asia/Jakarta');
        }
        if ($newStatus === Election::STATUS_CLOSED && ! $election->ends_at) {
            $election->ends_at = Carbon::now('Asia/Jakarta');
        }

        $election->save();

        if ($newStatus === Election::STATUS_CLOSED) {
            $this->electionService->finalizeAndSyncWinner($election);
        }

        AuditLog::log('update_status', 'Election', $election->id, ['status' => $oldStatus], ['status' => $newStatus]);

        $statusText = match ($newStatus) {
            Election::STATUS_ACTIVE => 'Pemungutan suara kini DIBUKA & LIVE! Seluruh pemilih terdaftar dapat menggunakan hak pilihnya.',
            Election::STATUS_PAUSED => 'Pemungutan suara dijeda sementara.',
            Election::STATUS_CLOSED => 'Pemilihan resmi DITUTUP & rekapitulasi pemenang telah dikunci.',
            default => 'Status pemilihan dikembalikan ke Draf Persiapan.',
        };

        return redirect()
            ->route('elections.show', ['election' => $election, 'tab' => $newStatus === Election::STATUS_CLOSED ? 'quickcount' : 'ballot'])
            ->with('success', $statusText);
    }

    /**
     * Hapus agenda pemilihan (hanya jika belum ditutup atau oleh Admin/Kesiswaan).
     */
    public function destroy(Election $election): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->electionService->canUserManageElection($user, $election)) {
            abort(403, 'Anda tidak berwenang menghapus pemilihan ini.');
        }

        foreach ($election->candidates as $candidate) {
            if ($candidate->photo_path && Storage::disk('public')->exists($candidate->photo_path)) {
                Storage::disk('public')->delete($candidate->photo_path);
            }
        }

        $title = $election->title;
        $election->delete();

        return redirect()->route('elections.index')->with('success', "Pemilihan '{$title}' berhasil dihapus.");
    }

    /**
     * Daftarkan pemilih tambahan (DPTb) untuk Siswa, Guru/TU, atau Pihak Luar sesuai aturan.
     */
    public function storeAdditionalVoter(StoreAdditionalVoterRequest $request, Election $election): RedirectResponse
    {
        try {
            $voter = $this->electionService->registerAdditionalVoter(
                $election,
                $request->validated(),
                Auth::user()
            );

            return redirect()
                ->route('elections.show', ['election' => $election, 'tab' => 'dpt'])
                ->with('success', "Pemilih Tambahan (DPTb) a.n. {$voter->full_name} berhasil didaftarkan. Kode Tiket Bilik: {$voter->voter_code}.");
        } catch (ValidationException $e) {
            return redirect()
                ->route('elections.show', ['election' => $election, 'tab' => 'dpt'])
                ->withErrors($e->errors())
                ->withInput();
        }
    }

    /**
     * Hapus pemilih tambahan (DPTb) selama belum memberikan suara.
     */
    public function destroyAdditionalVoter(Election $election, ElectionAdditionalVoter $additionalVoter): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->electionService->canUserManageElection($user, $election)) {
            abort(403, 'Anda tidak berwenang mengelola DPTb pemilihan ini.');
        }

        try {
            $name = $additionalVoter->full_name;
            $this->electionService->removeAdditionalVoter($election, $additionalVoter);

            return redirect()
                ->route('elections.show', ['election' => $election, 'tab' => 'dpt'])
                ->with('success', "Data pemilih tambahan (DPTb) a.n. {$name} berhasil dihapus.");
        } catch (ValidationException $e) {
            return redirect()
                ->route('elections.show', ['election' => $election, 'tab' => 'dpt'])
                ->with('error', collect($e->errors())->flatten()->first() ?: 'Gagal menghapus pemilih tambahan.');
        }
    }

    /**
     * Tambah kandidat / pasangan calon pada pemilihan.
     */
    public function storeCandidate(StoreElectionCandidateRequest $request, Election $election): RedirectResponse
    {
        $data = $request->validated();

        $existsNumber = $election->candidates()
            ->where('candidate_number', $data['candidate_number'])
            ->exists();

        if ($existsNumber) {
            return redirect()
                ->route('elections.show', ['election' => $election, 'tab' => 'candidates'])
                ->withInput()
                ->with('error', "Nomor urut {$data['candidate_number']} sudah digunakan oleh kandidat lain.");
        }

        [$primaryName, $primaryClass] = $this->resolveStudentNameAndClass(
            $data['primary_student_id'] ?? null,
            $data['primary_name'] ?? null,
            $data['primary_class'] ?? null
        );

        [$secondaryName, $secondaryClass] = $this->resolveStudentNameAndClass(
            $data['secondary_student_id'] ?? null,
            $data['secondary_name'] ?? null,
            $data['secondary_class'] ?? null
        );

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('elections/candidates', 'public');
        }

        ElectionCandidate::create([
            'election_id' => $election->id,
            'candidate_number' => (int) $data['candidate_number'],
            'primary_student_id' => $data['primary_student_id'] ?? null,
            'primary_name' => $primaryName,
            'primary_class' => $primaryClass,
            'secondary_student_id' => $data['secondary_student_id'] ?? null,
            'secondary_name' => $secondaryName ?: null,
            'secondary_class' => $secondaryClass ?: null,
            'photo_path' => $photoPath,
            'tagline' => $data['tagline'] ?? null,
            'vision' => $data['vision'] ?? null,
            'mission' => $data['mission'] ?? null,
            'programs' => $data['programs'] ?? null,
            'video_url' => $data['video_url'] ?? null,
        ]);

        return redirect()
            ->route('elections.show', ['election' => $election, 'tab' => 'candidates'])
            ->with('success', "Kandidat Nomor Urut {$data['candidate_number']} ({$primaryName}) berhasil ditambahkan.");
    }

    /**
     * Perbarui data kandidat / pasangan calon.
     */
    public function updateCandidate(StoreElectionCandidateRequest $request, Election $election, ElectionCandidate $candidate): RedirectResponse
    {
        if ($candidate->election_id !== $election->id) {
            abort(404);
        }

        $data = $request->validated();

        $duplicateNum = $election->candidates()
            ->where('candidate_number', $data['candidate_number'])
            ->where('id', '!=', $candidate->id)
            ->exists();

        if ($duplicateNum) {
            return redirect()
                ->route('elections.show', ['election' => $election, 'tab' => 'candidates'])
                ->with('error', "Nomor urut {$data['candidate_number']} sudah digunakan kandidat lain.");
        }

        [$primaryName, $primaryClass] = $this->resolveStudentNameAndClass(
            $data['primary_student_id'] ?? null,
            $data['primary_name'] ?? null,
            $data['primary_class'] ?? null
        );

        [$secondaryName, $secondaryClass] = $this->resolveStudentNameAndClass(
            $data['secondary_student_id'] ?? null,
            $data['secondary_name'] ?? null,
            $data['secondary_class'] ?? null
        );

        $photoPath = $candidate->photo_path;
        if ($request->hasFile('photo')) {
            if ($photoPath && Storage::disk('public')->exists($photoPath)) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $request->file('photo')->store('elections/candidates', 'public');
        }

        $candidate->update([
            'candidate_number' => (int) $data['candidate_number'],
            'primary_student_id' => $data['primary_student_id'] ?? null,
            'primary_name' => $primaryName,
            'primary_class' => $primaryClass,
            'secondary_student_id' => $data['secondary_student_id'] ?? null,
            'secondary_name' => $secondaryName ?: null,
            'secondary_class' => $secondaryClass ?: null,
            'photo_path' => $photoPath,
            'tagline' => $data['tagline'] ?? null,
            'vision' => $data['vision'] ?? null,
            'mission' => $data['mission'] ?? null,
            'programs' => $data['programs'] ?? null,
            'video_url' => $data['video_url'] ?? null,
        ]);

        return redirect()
            ->route('elections.show', ['election' => $election, 'tab' => 'candidates'])
            ->with('success', "Profil Kandidat Nomor Urut {$candidate->formatted_number} berhasil diperbarui.");
    }

    /**
     * Hapus kandidat (aman: dicegah jika sudah memiliki perolehan suara pada pemilihan berjalan).
     */
    public function destroyCandidate(Election $election, ElectionCandidate $candidate): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->electionService->canUserManageElection($user, $election)) {
            abort(403);
        }

        if ($candidate->election_id !== $election->id) {
            abort(404);
        }

        if ($candidate->votes()->exists()) {
            return redirect()
                ->route('elections.show', ['election' => $election, 'tab' => 'candidates'])
                ->with('error', 'Kandidat tidak dapat dihapus karena sudah memiliki suara sah yang masuk di kotak suara.');
        }

        if ($candidate->photo_path && Storage::disk('public')->exists($candidate->photo_path)) {
            Storage::disk('public')->delete($candidate->photo_path);
        }

        $candidate->delete();

        return redirect()
            ->route('elections.show', ['election' => $election, 'tab' => 'candidates'])
            ->with('success', 'Kandidat berhasil dihapus dari daftar surat suara.');
    }

    /**
     * Pencoblosan Online Mandiri oleh Pemilih yang Sedang Login (Siswa maupun Kepala Sekolah, Guru & Staf TU).
     */
    public function castVote(Request $request, Election $election): RedirectResponse
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'candidate_id' => ['required', 'integer', 'exists:election_candidates,id'],
        ]);

        $candidate = ElectionCandidate::where('election_id', $election->id)
            ->findOrFail($validated['candidate_id']);

        $student = $this->electionService->resolveAuthenticatedStudent($user);
        $isPtk = ! $student && $this->electionService->isUserEligibleAsPtk($user);

        if (! $student && ! $isPtk) {
            return redirect()
                ->route('elections.show', ['election' => $election, 'tab' => 'ballot'])
                ->with('error', 'Akun Anda tidak termasuk dalam Daftar Pemilih Tetap. Silakan gunakan Mode Bilik Suara untuk pemilih dengan NISN/NIP.');
        }

        try {
            if ($student) {
                $participation = $this->electionService->castVote(
                    $election,
                    $candidate,
                    $student,
                    'online',
                    $user,
                    $request->ip()
                );
                $voterName = $student->name;
            } else {
                $teacher = $this->electionService->resolveAuthenticatedTeacher($user);
                $participation = $this->electionService->castPtkVote(
                    $election,
                    $candidate,
                    $teacher,
                    $user,
                    'online',
                    $request->ip()
                );
                $voterName = $teacher?->name ?? $user->name;
            }

            return redirect()
                ->route('elections.show', ['election' => $election, 'tab' => 'ballot'])
                ->with('success', "Terima kasih {$voterName}! Suara Anda telah masuk secara rahasia. Kode Bukti Pilih: {$participation->receipt_code}");
        } catch (ValidationException $e) {
            return redirect()
                ->route('elections.show', ['election' => $election, 'tab' => 'ballot'])
                ->with('error', collect($e->errors())->flatten()->first() ?: 'Gagal menyimpan suara.');
        }
    }

    /**
     * Halaman Mode TPS Bilik Suara Kiosk (Scan RFID / Input NISN oleh Panitia untuk Pencoblosan di Tempat).
     */
    public function booth(Election $election): View
    {
        $user = Auth::user();
        if (! $this->electionService->canUserManageElection($user, $election)) {
            abort(403, 'Hanya panitia / admin / pembina berwenang yang dapat membuka Mode Bilik Suara TPS.');
        }

        if (! $election->enable_booth_mode) {
            abort(403, 'Mode TPS Bilik Suara dinonaktifkan pada pengaturan pemilihan ini.');
        }

        $election->load(['extracurricular', 'candidates' => fn ($q) => $q->orderBy('candidate_number')]);
        $analytics = $this->electionService->getAnalytics($election);

        return view('elections.booth', compact('election', 'analytics'));
    }

    /**
     * API Lookup Pemilih untuk Mode TPS Bilik Suara (via Kartu RFID / NISN / NIS / NIP GTK).
     */
    public function boothLookup(Request $request, Election $election): JsonResponse
    {
        $user = Auth::user();
        if (! $this->electionService->canUserManageElection($user, $election)) {
            return response()->json(['ok' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if (! $election->enable_booth_mode) {
            return response()->json(['ok' => false, 'message' => 'Mode Bilik Suara tidak aktif pada pemilihan ini.'], 403);
        }

        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:100'],
        ]);

        $resolved = $this->electionService->resolveAnyBoothVoter($validated['identifier'], $election);

        if (! $resolved) {
            return response()->json([
                'ok' => false,
                'message' => 'Data pemilih tidak ditemukan. Periksa kembali kartu RFID, NISN/NIS siswa, NIP GTK, atau Kode Tiket / Nomor Identitas DPTb.',
            ], 404);
        }

        if ($resolved['type'] === 'additional') {
            /** @var ElectionAdditionalVoter $additional */
            $additional = $resolved['additional'];
            $status = $this->electionService->evaluateAdditionalVoterStatus($election, $additional);

            if (! $status['eligible']) {
                return response()->json([
                    'ok' => false,
                    'has_voted' => $status['has_voted'],
                    'message' => $status['reason'] ?? 'Pemilih DPTb tidak berhak memilih pada pemilihan ini.',
                    'student' => [
                        'voter_type' => 'additional',
                        'id' => $additional->id,
                        'name' => $additional->full_name,
                        'nisn' => $additional->identity_number.' ('.$additional->voter_code.')',
                        'class_name' => $additional->unit_or_origin.' • '.$additional->category_label,
                        'receipt_code' => $status['participation']?->receipt_code,
                        'voted_at' => $status['participation']?->voted_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB',
                    ],
                ], 422);
            }

            return response()->json([
                'ok' => true,
                'cast_method' => 'booth_dptb',
                'student' => [
                    'voter_type' => 'additional',
                    'id' => $additional->id,
                    'name' => $additional->full_name,
                    'nis' => $additional->voter_code,
                    'nisn' => $additional->identity_number.' • Kode '.$additional->voter_code,
                    'gender' => $additional->gender,
                    'class_name' => $additional->unit_or_origin.' ('.$additional->category_label.')',
                    'initials' => collect(explode(' ', $additional->full_name))->filter()->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode(''),
                ],
            ]);
        }

        if ($resolved['type'] === 'student') {
            $student = $resolved['student'];
            $status = $this->electionService->evaluateVoterStatus($election, $student);

            if (! $status['eligible']) {
                return response()->json([
                    'ok' => false,
                    'has_voted' => $status['has_voted'],
                    'message' => $status['reason'] ?? 'Siswa tidak berhak memilih pada pemilihan ini.',
                    'student' => [
                        'voter_type' => 'student',
                        'id' => $student->id,
                        'name' => $student->name,
                        'nisn' => $student->nisn,
                        'class_name' => $student->schoolClass?->name ?? $student->current_rombel ?? '-',
                        'receipt_code' => $status['participation']?->receipt_code,
                        'voted_at' => $status['participation']?->voted_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB',
                    ],
                ], 422);
            }

            $detectedMethod = (! empty($student->rfid_uid) && trim($validated['identifier']) === trim($student->rfid_uid))
                ? 'booth_rfid'
                : 'booth_nisn';

            return response()->json([
                'ok' => true,
                'cast_method' => $detectedMethod,
                'student' => [
                    'voter_type' => 'student',
                    'id' => $student->id,
                    'name' => $student->name,
                    'nis' => $student->nis,
                    'nisn' => $student->nisn,
                    'gender' => $student->gender,
                    'class_name' => $student->schoolClass?->name ?? $student->current_rombel ?? '-',
                    'initials' => collect(explode(' ', $student->name))->filter()->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode(''),
                ],
            ]);
        }

        $teacher = $resolved['teacher'];
        $ptkUser = $resolved['user'] ?? null;
        $status = $this->electionService->evaluatePtkVoterStatus($election, $teacher, $ptkUser);

        if (! $status['eligible']) {
            return response()->json([
                'ok' => false,
                'has_voted' => $status['has_voted'],
                'message' => $status['reason'] ?? 'Pemilih GTK tidak berhak memilih pada pemilihan ini.',
                'student' => [
                    'voter_type' => 'ptk',
                    'id' => $teacher->id,
                    'name' => $teacher->name,
                    'nisn' => $teacher->nip,
                    'class_name' => $teacher->position ?: $teacher->employment_type,
                    'receipt_code' => $status['participation']?->receipt_code,
                    'voted_at' => $status['participation']?->voted_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB',
                ],
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'cast_method' => 'booth_nip',
            'student' => [
                'voter_type' => 'ptk',
                'id' => $teacher->id,
                'name' => $teacher->name,
                'nis' => $teacher->nip,
                'nisn' => $teacher->nip,
                'gender' => $teacher->gender,
                'class_name' => $teacher->position ?: ($teacher->employment_type ?: 'GTK'),
                'initials' => collect(explode(' ', $teacher->name))->filter()->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode(''),
            ],
        ]);
    }

    /**
     * API Pencoblosan dari Mode TPS Bilik Suara (Siswa maupun GTK).
     */
    public function boothVote(Request $request, Election $election): JsonResponse
    {
        $user = Auth::user();
        if (! $this->electionService->canUserManageElection($user, $election)) {
            return response()->json(['ok' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'voter_type' => ['nullable', Rule::in(['student', 'ptk', 'additional'])],
            'student_id' => ['required', 'integer'],
            'candidate_id' => ['required', 'integer', 'exists:election_candidates,id'],
            'cast_method' => ['nullable', Rule::in(['booth_rfid', 'booth_nisn', 'booth_nip', 'booth_dptb'])],
        ]);

        $voterType = $validated['voter_type'] ?? 'student';
        $candidate = ElectionCandidate::where('election_id', $election->id)->findOrFail($validated['candidate_id']);

        try {
            if ($voterType === 'additional') {
                $additionalVoter = ElectionAdditionalVoter::where('election_id', $election->id)->findOrFail($validated['student_id']);
                $participation = $this->electionService->castAdditionalVoterVote(
                    $election,
                    $candidate,
                    $additionalVoter,
                    $validated['cast_method'] ?? 'booth_dptb',
                    $request->ip()
                );
                $voterName = $additionalVoter->full_name;
            } elseif ($voterType === 'ptk') {
                $teacher = Teacher::with('user')->findOrFail($validated['student_id']);
                $participation = $this->electionService->castPtkVote(
                    $election,
                    $candidate,
                    $teacher,
                    $teacher->user,
                    $validated['cast_method'] ?? 'booth_nip',
                    $request->ip()
                );
                $voterName = $teacher->name;
            } else {
                $student = Student::with('schoolClass')->findOrFail($validated['student_id']);
                $participation = $this->electionService->castVote(
                    $election,
                    $candidate,
                    $student,
                    $validated['cast_method'] ?? 'booth_nisn',
                    $user,
                    $request->ip()
                );
                $voterName = $student->name;
            }

            $analytics = $this->electionService->getAnalytics($election);

            return response()->json([
                'ok' => true,
                'message' => 'Suara sah telah tercatat di kotak suara digital.',
                'receipt_code' => $participation->receipt_code,
                'voted_at' => $participation->voted_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s').' WIB',
                'student_name' => $voterName,
                'analytics' => [
                    'participations_count' => $analytics['participations_count'],
                    'dpt_count' => $analytics['dpt_count'],
                    'turnout_pct' => $analytics['turnout_pct'],
                ],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'ok' => false,
                'message' => collect($e->errors())->flatten()->first() ?: 'Gagal memproses suara.',
            ], 422);
        }
    }

    /**
     * Sinkronisasi pemenang resmi (dan penetapan Ketua Ekstrakurikuler terpilih).
     */
    public function syncWinner(Election $election): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->electionService->canUserManageElection($user, $election)) {
            abort(403);
        }

        $winner = $this->electionService->finalizeAndSyncWinner($election);

        if (! $winner) {
            return redirect()
                ->route('elections.show', ['election' => $election, 'tab' => 'quickcount'])
                ->with('error', 'Pemenang tunggal belum dapat ditetapkan (belum ada suara masuk atau perolehan suara masih seri/imbang).');
        }

        $msg = $election->category === Election::CATEGORY_EXTRACURRICULAR
            ? "Pemenang ditetapkan: {$winner->display_name}. Jabatan Ketua pada {$election->extracurricular?->name} berhasil disinkronkan!"
            : "Pemenang resmi ditetapkan: {$winner->display_name} (No. Urut {$winner->formatted_number}).";

        return redirect()
            ->route('elections.show', ['election' => $election, 'tab' => 'quickcount'])
            ->with('success', $msg);
    }

    /**
     * Cetak Berita Acara Resmi Hasil Pemilihan (A4/F4 dengan Kop Sekolah).
     */
    public function printMinutes(Election $election): View
    {
        $user = Auth::user();
        if (! $this->electionService->canUserManageElection($user, $election) && ! $user?->isPengawasPembina()) {
            abort(403, 'Hanya panitia / admin / pembina berwenang yang dapat mencetak Berita Acara.');
        }

        $election->load(['extracurricular.teacher', 'winnerCandidate', 'candidates' => fn ($q) => $q->orderBy('candidate_number')]);
        $analytics = $this->electionService->getAnalytics($election);
        $school = SchoolIdentity::current();
        $headmaster = Teacher::getHeadmaster();
        $wakasekKesiswaan = Teacher::getWakasekKesiswaan();

        return view('elections.print_minutes', compact('election', 'analytics', 'school', 'headmaster', 'wakasekKesiswaan'));
    }

    /**
     * Cetak Daftar Pemilih Tetap (DPT) & Daftar Hadir Pemungutan Suara.
     */
    public function printDpt(Election $election, Request $request): View
    {
        $user = Auth::user();
        if (! $this->electionService->canUserManageElection($user, $election) && ! $user?->isPengawasPembina()) {
            abort(403);
        }

        $classId = $request->query('class_id');
        $dptQuery = $this->electionService->eligibleVotersQuery($election)->with('schoolClass');
        $selectedClass = null;

        if ($classId) {
            $dptQuery->where('class_id', $classId);
            $selectedClass = SchoolClass::find($classId);
        }

        $students = $dptQuery->orderBy('class_id')->orderBy('name')->get();
        $studentParts = ElectionParticipation::where('election_id', $election->id)
            ->where('voter_type', 'student')
            ->get();
        $participations = $studentParts->whereNotNull('student_id')->keyBy('student_id');
        $participationsByUser = $studentParts->whereNotNull('user_id')->keyBy('user_id');

        $ptkTeachers = collect();
        $ptkParticipationsByTeacher = collect();
        $ptkParticipationsByUser = collect();
        if ($election->includesPtk() && ! $selectedClass) {
            $ptkTeachers = $this->electionService->eligiblePtkQuery()
                ->with('user:id,name,nip')
                ->orderBy('employment_type')
                ->orderBy('name')
                ->get();
            $ptkParts = ElectionParticipation::where('election_id', $election->id)
                ->where('voter_type', 'ptk')
                ->get();
            $ptkParticipationsByTeacher = $ptkParts->whereNotNull('teacher_id')->keyBy('teacher_id');
            $ptkParticipationsByUser = $ptkParts->whereNotNull('user_id')->keyBy('user_id');
        }

        $additionalVoters = $election->additionalVoters()
            ->with('participation')
            ->where('is_active', true)
            ->orderBy('voter_category')
            ->orderBy('full_name')
            ->get();
        $school = SchoolIdentity::current();

        return view('elections.print_dpt', compact(
            'election',
            'students',
            'participations',
            'participationsByUser',
            'ptkTeachers',
            'ptkParticipationsByTeacher',
            'ptkParticipationsByUser',
            'additionalVoters',
            'selectedClass',
            'school'
        ));
    }

    /**
     * Helper menyelesaikan nama dan kelas dari Student ID atau input manual.
     *
     * @return array{0: string, 1: ?string}
     */
    protected function resolveStudentNameAndClass(mixed $studentId, ?string $fallbackName, ?string $fallbackClass): array
    {
        if (! empty($studentId)) {
            $student = Student::with('schoolClass')->find($studentId);
            if ($student) {
                $className = $fallbackClass ?: ($student->schoolClass?->name ?? $student->current_rombel ?? null);

                return [$student->name, $className];
            }
        }

        return [trim((string) $fallbackName), $fallbackClass ? trim($fallbackClass) : null];
    }
}
