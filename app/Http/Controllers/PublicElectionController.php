<?php

namespace App\Http\Controllers;

use App\Models\Election;
use App\Models\ElectionAdditionalVoter;
use App\Models\ElectionCandidate;
use App\Models\Extracurricular;
use App\Models\SchoolClass;
use App\Models\SchoolIdentity;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\ElectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublicElectionController extends Controller
{
    public function __construct(
        protected ElectionService $electionService
    ) {}

    /**
     * Layar Monitor Real-Time Publik (Dapat Dilihat Banyak Orang di TV / Proyektor Aula / Web Tanpa Login).
     */
    public function monitor(Request $request, ?Election $election = null): View
    {
        $elections = Election::with(['extracurricular', 'winnerCandidate'])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 WHEN status = 'closed' THEN 1 WHEN status = 'paused' THEN 2 ELSE 3 END")
            ->latest('id')
            ->get();

        $selectedElection = $election;
        if (! $selectedElection) {
            $requestedId = $request->query('election_id');
            if ($requestedId) {
                $selectedElection = $elections->firstWhere('id', (int) $requestedId);
            }
        }
        if (! $selectedElection) {
            $selectedElection = $elections->first();
        }

        if ($selectedElection) {
            $selectedElection->load([
                'extracurricular.teacher',
                'winnerCandidate',
                'candidates' => fn ($q) => $q->orderBy('candidate_number'),
            ]);
        }

        $analytics = $selectedElection ? $this->electionService->getAnalytics($selectedElection) : null;
        $school = SchoolIdentity::current();
        $schoolName = SchoolSetting::get('school_name', $school->name);

        $canShowCandidateTally = $selectedElection
            ? ($selectedElection->allow_public_quick_count || $selectedElection->status === Election::STATUS_CLOSED)
            : false;

        $studentDpt = Student::where('is_active', true)->count();
        $ptkDpt = $this->electionService->eligiblePtkQuery()->count();
        $standbyStats = [
            'student_dpt' => $studentDpt,
            'ptk_dpt' => $ptkDpt,
            'total_dpt' => $studentDpt + $ptkDpt,
            'class_count' => SchoolClass::count(),
            'extra_count' => Extracurricular::where('is_active', true)->count(),
        ];

        return view('elections.monitor', compact(
            'elections',
            'selectedElection',
            'analytics',
            'school',
            'schoolName',
            'canShowCandidateTally',
            'standbyStats'
        ));
    }

    /**
     * Endpoint JSON Polling Real-Time untuk Monitor Publik (Auto-refresh per 4 detik).
     */
    public function monitorData(Election $election): JsonResponse
    {
        $analytics = $this->electionService->getAnalytics($election);
        $canShowTally = $election->allow_public_quick_count || $election->status === Election::STATUS_CLOSED;

        if (! $canShowTally) {
            return response()->json([
                'public_hidden' => true,
                'effective_state' => $election->getEffectiveState(),
                'status_label' => $election->status_label,
                'include_ptk' => $analytics['include_ptk'],
                'dpt_count' => $analytics['dpt_count'],
                'student_dpt_count' => $analytics['student_dpt_count'],
                'ptk_dpt_count' => $analytics['ptk_dpt_count'],
                'additional_dpt_count' => $analytics['additional_dpt_count'],
                'participations_count' => $analytics['participations_count'],
                'student_voted_count' => $analytics['student_voted_count'],
                'ptk_voted_count' => $analytics['ptk_voted_count'],
                'additional_voted_count' => $analytics['additional_voted_count'],
                'student_turnout_pct' => $analytics['student_turnout_pct'],
                'ptk_turnout_pct' => $analytics['ptk_turnout_pct'],
                'additional_turnout_pct' => $analytics['additional_turnout_pct'],
                'remaining_voters' => $analytics['remaining_voters'],
                'turnout_pct' => $analytics['turnout_pct'],
                'integrity_verified' => $analytics['integrity_verified'],
                'level_breakdown' => $analytics['level_breakdown'],
                'class_breakdown' => $analytics['class_breakdown'],
                'voter_group_breakdown' => $analytics['voter_group_breakdown'],
                'gender_breakdown' => $analytics['gender_breakdown'],
                'method_breakdown' => $analytics['method_breakdown'],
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
     * Bilik Suara Publik Bergaya Portal Orang Tua (Tanpa Login - Cukup Masukkan NISN Siswa atau NIP Kepala Sekolah/Guru/TU).
     */
    public function publicBooth(Request $request, ?Election $election = null): View
    {
        $identifier = trim((string) ($request->input('nisn') ?? $request->input('identifier') ?? ''));
        $school = SchoolIdentity::current();
        $schoolName = SchoolSetting::get('school_name', $school->name);

        $voter = null;
        $voterType = null;
        $errorMessage = null;
        $ballots = collect();

        if ($identifier !== '') {
            $resolved = $this->electionService->resolveAnyBoothVoter($identifier, $election);

            if (! $resolved) {
                $errorMessage = "Data pemilih dengan NISN / NIP / Kode DPTb / NIK \"{$identifier}\" tidak ditemukan pada daftar pemilih aktif SMAN 1 Lengkong. Pastikan nomor yang dimasukkan sudah benar atau hubungi Panitia DPTb.";
            } else {
                $voterType = $resolved['type'];
                $voter = match ($voterType) {
                    'student' => $resolved['student'],
                    'ptk' => $resolved['teacher'],
                    'additional' => $resolved['additional'],
                    default => null,
                };

                $electionsQuery = Election::with([
                    'extracurricular',
                    'candidates' => fn ($q) => $q->orderBy('candidate_number'),
                ])
                    ->where('enable_booth_mode', true)
                    ->where('status', Election::STATUS_ACTIVE)
                    ->orderByRaw("CASE WHEN category = 'osis' THEN 0 WHEN category = 'mpk' THEN 1 ELSE 2 END")
                    ->orderBy('id');

                if ($election) {
                    $electionsQuery->where('id', $election->id);
                }

                $candidateElections = $electionsQuery->get();
                $normalizedIdentifier = Str::lower($identifier);

                $ballots = $candidateElections->map(function (Election $el) use ($voterType, $voter, $resolved, $identifier, $normalizedIdentifier, $election) {
                    if ($voterType === 'additional') {
                        /** @var ElectionAdditionalVoter $addBase */
                        $addBase = $voter;
                        $searchedByTicketCode = Str::lower($addBase->voter_code) === $normalizedIdentifier;

                        $matchingAdd = ($addBase->election_id === $el->id)
                            ? $addBase
                            : ($searchedByTicketCode
                                ? null
                                : ElectionAdditionalVoter::where('election_id', $el->id)
                                    ->where('is_active', true)
                                    ->whereRaw('LOWER(identity_number) = ?', [$normalizedIdentifier])
                                    ->first());

                        if (! $matchingAdd) {
                            if ($election === null) {
                                return null;
                            }

                            return [
                                'election' => $el,
                                'status' => $this->electionService->evaluateAdditionalVoterStatus($el, $addBase),
                                'in_scope' => false,
                                'voter_type' => 'additional',
                                'voter_id' => $addBase->id,
                                'cast_method' => 'booth_dptb',
                            ];
                        }

                        return [
                            'election' => $el,
                            'status' => $this->electionService->evaluateAdditionalVoterStatus($el, $matchingAdd),
                            'in_scope' => true,
                            'voter_type' => 'additional',
                            'voter_id' => $matchingAdd->id,
                            'cast_method' => 'booth_dptb',
                        ];
                    }

                    if ($voterType === 'student') {
                        $status = $this->electionService->evaluateVoterStatus($el, $voter);
                        $inScope = $this->electionService->isStudentInScope($el, $voter);

                        if (! $inScope && ! $status['has_voted']) {
                            $addFallback = ElectionAdditionalVoter::where('election_id', $el->id)
                                ->where('is_active', true)
                                ->whereIn('identity_number', array_filter([$identifier, $voter->nisn, $voter->nis]))
                                ->first();

                            if ($addFallback) {
                                return [
                                    'election' => $el,
                                    'status' => $this->electionService->evaluateAdditionalVoterStatus($el, $addFallback),
                                    'in_scope' => true,
                                    'voter_type' => 'additional',
                                    'voter_id' => $addFallback->id,
                                    'cast_method' => 'booth_dptb',
                                ];
                            }
                        }

                        return [
                            'election' => $el,
                            'status' => $status,
                            'in_scope' => $inScope,
                            'voter_type' => 'student',
                            'voter_id' => $voter->id,
                            'cast_method' => (! empty($voter->rfid_uid) && trim($identifier) === trim($voter->rfid_uid)) ? 'booth_rfid' : 'booth_nisn',
                        ];
                    }

                    $status = $this->electionService->evaluatePtkVoterStatus($el, $voter, $resolved['user'] ?? null);
                    $inScope = $el->includesPtk();

                    if (! $inScope && ! $status['has_voted']) {
                        $addFallback = ElectionAdditionalVoter::where('election_id', $el->id)
                            ->where('is_active', true)
                            ->whereIn('identity_number', array_filter([$identifier, $voter->nip, $voter->nik, $voter->nuptk]))
                            ->first();

                        if ($addFallback) {
                            return [
                                'election' => $el,
                                'status' => $this->electionService->evaluateAdditionalVoterStatus($el, $addFallback),
                                'in_scope' => true,
                                'voter_type' => 'additional',
                                'voter_id' => $addFallback->id,
                                'cast_method' => 'booth_dptb',
                            ];
                        }
                    }

                    return [
                        'election' => $el,
                        'status' => $status,
                        'in_scope' => $inScope,
                        'voter_type' => 'ptk',
                        'voter_id' => $voter->id,
                        'cast_method' => 'booth_nip',
                    ];
                })->filter(fn ($item) => $item !== null && ($item['in_scope'] || $item['status']['has_voted'] || $election !== null))->values();
            }
        }

        $activeMonitorElection = $election ?? Election::where('status', Election::STATUS_ACTIVE)->first() ?? Election::first();

        return view('elections.public_booth', compact(
            'identifier',
            'school',
            'schoolName',
            'election',
            'voter',
            'voterType',
            'errorMessage',
            'ballots',
            'activeMonitorElection'
        ));
    }

    /**
     * Proses Simpan Suara dari Bilik Suara Publik (Tanpa Login - Menggunakan NISN / NIP / RFID).
     */
    public function publicBoothVote(Request $request, Election $election): RedirectResponse
    {
        if (! $election->enable_booth_mode) {
            return redirect()
                ->route('public.elections.booth')
                ->with('error', 'Mode Bilik Suara tidak aktif pada pemilihan ini.');
        }

        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:100'],
            'voter_type' => ['required', Rule::in(['student', 'ptk', 'additional'])],
            'voter_id' => ['required', 'integer'],
            'candidate_id' => ['required', 'integer', 'exists:election_candidates,id'],
            'cast_method' => ['nullable', Rule::in(['booth_rfid', 'booth_nisn', 'booth_nip', 'booth_dptb'])],
            'single_election' => ['nullable', 'boolean'],
        ]);

        $candidate = ElectionCandidate::where('election_id', $election->id)->findOrFail($validated['candidate_id']);
        $identifier = trim($validated['identifier']);
        $isSingleElection = $request->boolean('single_election');

        try {
            if ($validated['voter_type'] === 'additional') {
                $additionalVoter = ElectionAdditionalVoter::where('election_id', $election->id)
                    ->where('is_active', true)
                    ->findOrFail($validated['voter_id']);
                $participation = $this->electionService->castAdditionalVoterVote(
                    $election,
                    $candidate,
                    $additionalVoter,
                    $validated['cast_method'] ?? 'booth_dptb',
                    $request->ip()
                );
                $voterName = $additionalVoter->full_name;

                $searchedByCode = Str::lower($identifier) === Str::lower($additionalVoter->voter_code);
                $remainingEligibleCount = ($isSingleElection || $searchedByCode) ? 0 : ElectionAdditionalVoter::with('election')
                    ->where('election_id', '!=', $election->id)
                    ->where('is_active', true)
                    ->whereRaw('LOWER(identity_number) = ?', [Str::lower($additionalVoter->identity_number)])
                    ->whereHas('election', fn ($q) => $q->where('enable_booth_mode', true)->where('status', Election::STATUS_ACTIVE))
                    ->get()
                    ->filter(fn (ElectionAdditionalVoter $row) => $row->election && $this->electionService->evaluateAdditionalVoterStatus($row->election, $row)['eligible'])
                    ->count();
            } elseif ($validated['voter_type'] === 'ptk') {
                $teacher = Teacher::with('user')->where('is_active', true)->findOrFail($validated['voter_id']);
                $participation = $this->electionService->castPtkVote(
                    $election,
                    $candidate,
                    $teacher,
                    $teacher->user,
                    $validated['cast_method'] ?? 'booth_nip',
                    $request->ip()
                );
                $voterName = $teacher->name;

                $remainingEligibleCount = $isSingleElection ? 0 : Election::where('enable_booth_mode', true)
                    ->where('status', Election::STATUS_ACTIVE)
                    ->where('id', '!=', $election->id)
                    ->where('include_ptk', true)
                    ->get()
                    ->filter(fn (Election $el) => $this->electionService->evaluatePtkVoterStatus($el, $teacher, $teacher->user)['eligible'])
                    ->count();
            } else {
                $student = Student::with('schoolClass')->where('is_active', true)->findOrFail($validated['voter_id']);
                $method = (! empty($student->rfid_uid) && $identifier === trim($student->rfid_uid)) ? 'booth_rfid' : 'booth_nisn';
                $participation = $this->electionService->castVote(
                    $election,
                    $candidate,
                    $student,
                    $validated['cast_method'] ?? $method,
                    null,
                    $request->ip()
                );
                $voterName = $student->name;

                $remainingEligibleCount = $isSingleElection ? 0 : Election::where('enable_booth_mode', true)
                    ->where('status', Election::STATUS_ACTIVE)
                    ->where('id', '!=', $election->id)
                    ->get()
                    ->filter(fn (Election $el) => $this->electionService->evaluateVoterStatus($el, $student)['eligible'])
                    ->count();
            }

            if ($remainingEligibleCount === 0) {
                $targetRoute = $isSingleElection
                    ? route('public.elections.booth', $election)
                    : route('public.elections.booth');

                return redirect($targetRoute)->with('vote_completed', [
                    'voter_name' => $voterName,
                    'election_title' => $election->title,
                    'receipt_code' => $participation->receipt_code,
                    'voted_at' => $participation->voted_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s').' WIB',
                ]);
            }

            return redirect()
                ->route('public.elections.booth', ['nisn' => $identifier])
                ->with('success', "Terima kasih {$voterName}! Suara Anda pada {$election->title} telah sah tercatat (Kode Bukti: {$participation->receipt_code}). Masih ada {$remainingEligibleCount} pemilihan lain yang dapat Anda pilih di bawah.");
        } catch (ValidationException $e) {
            return redirect()
                ->route('public.elections.booth', array_filter([
                    'election' => $isSingleElection ? $election->id : null,
                    'nisn' => $identifier,
                ]))
                ->with('error', collect($e->errors())->flatten()->first() ?: 'Gagal menyimpan suara.');
        }
    }
}
