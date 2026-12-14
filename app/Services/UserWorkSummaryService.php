<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\BkCounselingSession;
use App\Models\CbtExam;
use App\Models\CbtExamQuestion;
use App\Models\CbtSession;
use App\Models\CourseClass;
use App\Models\HabitDailyLog;
use App\Models\KurnasCocurricularScore;
use App\Models\KurnasCourseScore;
use App\Models\KurnasExtracurricularScore;
use App\Models\KurnasHomeroomRecord;
use App\Models\LearningObjective;
use App\Models\LearningOutcome;
use App\Models\LessonPlan;
use App\Models\LibraryLoan;
use App\Models\LmsAssignment;
use App\Models\LmsAssignmentSubmission;
use App\Models\LmsMaterial;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAttempt;
use App\Models\LmsSubjectAttendance;
use App\Models\LmsSubjectAttendanceLog;
use App\Models\QuestionBank;
use App\Models\QuranTadarusLog;
use App\Models\QuranTahfidzRecord;
use App\Models\TeachingJournal;
use App\Models\User;
use App\Models\Violation;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class UserWorkSummaryService
{
    /**
     * Summarize per-module dimension counts and real domain work output for a user.
     *
     * @return array{
     *     metrics: array{
     *         login_count: int,
     *         direct_login_count: int,
     *         remember_login_count: int,
     *         admin_switch_count: int,
     *         system_actions_count: int,
     *         total_logs_count: int,
     *         active_days_count: int,
     *         first_activity_at: ?Carbon,
     *         last_activity_at: ?Carbon,
     *         last_login_at: ?Carbon,
     *         session_context_note: ?string
     *     },
     *     dimensions: array<int, array{
     *         key: string,
     *         label: string,
     *         short: string,
     *         color: string,
     *         count: int,
     *         percentage: float
     *     }>,
     *     work_cards: array<int, array{
     *         category: string,
     *         label: string,
     *         count: int,
     *         unit: string,
     *         color: string,
     *         details: array<int, string>
     *     }>,
     *     recent_devices: array<int, array{ip: string, agent: string, last_seen: string, count: int}>
     * }
     */
    public function buildForUser(User $user, ?string $startDate = null, ?string $endDate = null): array
    {
        $logsQuery = AuditLog::where('user_id', $user->id)
            ->with('actor:id,name');

        if ($startDate) {
            $logsQuery->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $logsQuery->whereDate('created_at', '<=', $endDate);
        }

        /** @var Collection<int, AuditLog> $logs */
        $logs = $logsQuery->latest()->get(['id', 'user_id', 'actor_id', 'action', 'auditable_type', 'auditable_id', 'description', 'module', 'old_values', 'new_values', 'ip_address', 'user_agent', 'created_at']);

        $loginCount = 0;
        $directLoginCount = 0;
        $rememberLoginCount = 0;
        $adminSwitchCount = 0;
        $systemActionsCount = 0;
        $activeDates = [];
        $dimCounts = [];
        $devices = [];

        foreach ($logs as $log) {
            $presented = AuditLogPresenterService::present($log);
            $act = strtoupper((string) $log->action);

            if ($presented['is_login']) {
                $loginCount++;
                if ($act === 'LOGIN_REMEMBER') {
                    $rememberLoginCount++;
                } else {
                    $directLoginCount++;
                }
            }

            if ($act === 'QUICK_ROLE_SWITCH') {
                $adminSwitchCount++;
            }

            if (! $presented['is_session_boundary']) {
                $systemActionsCount++;
            }

            if ($log->created_at) {
                $activeDates[$log->created_at->toDateString()] = true;
            }

            $dimKey = $presented['module_key'];
            $dimCounts[$dimKey] = ($dimCounts[$dimKey] ?? 0) + 1;

            if ($log->ip_address || $log->user_agent) {
                $devKey = ($log->ip_address ?? '-').'|'.md5((string) $log->user_agent);
                if (! isset($devices[$devKey])) {
                    $devices[$devKey] = [
                        'ip' => $log->ip_address ?: '-',
                        'agent' => $this->simplifyUserAgent($log->user_agent),
                        'last_seen' => $log->created_at?->format('d M Y H:i') ?? '-',
                        'count' => 0,
                    ];
                }
                $devices[$devKey]['count']++;
            }
        }

        $totalLogs = $logs->count();
        $dimensions = [];
        foreach (AuditLogPresenterService::DIMENSIONS as $key => $meta) {
            $count = $dimCounts[$key] ?? 0;
            if ($count > 0) {
                $dimensions[] = [
                    'key' => $key,
                    'label' => $meta['label'],
                    'short' => $meta['short'],
                    'color' => $meta['color'],
                    'count' => $count,
                    'percentage' => $totalLogs > 0 ? round(($count / $totalLogs) * 100, 1) : 0.0,
                ];
            }
        }
        usort($dimensions, fn (array $a, array $b) => $b['count'] <=> $a['count']);

        $lastLoginLog = $logs->first(fn (AuditLog $l) => in_array(strtoupper((string) $l->action), AuditLog::LOGIN_ACTIONS, true));

        $sessionContextNote = $this->resolveSessionContextNote($user, $loginCount, $systemActionsCount, $adminSwitchCount, $startDate);

        $workCards = $this->collectDomainWorkCards($user, $startDate, $endDate);

        return [
            'metrics' => [
                'login_count' => $loginCount,
                'direct_login_count' => $directLoginCount,
                'remember_login_count' => $rememberLoginCount,
                'admin_switch_count' => $adminSwitchCount,
                'system_actions_count' => $systemActionsCount,
                'total_logs_count' => $totalLogs,
                'active_days_count' => count($activeDates),
                'first_activity_at' => $logs->last()?->created_at,
                'last_activity_at' => $logs->first()?->created_at,
                'last_login_at' => $lastLoginLog?->created_at,
                'session_context_note' => $sessionContextNote,
            ],
            'dimensions' => $dimensions,
            'work_cards' => $workCards,
            'recent_devices' => array_slice(array_values($devices), 0, 5),
        ];
    }

    /**
     * Build lightweight per-user dimension badges for the main recap table without N+1 queries.
     *
     * @param  array<int, int>  $userIds
     * @return array<int, array{
     *     dimensions: array<int, array{key: string, short: string, color: string, count: int}>,
     *     has_prior_login: bool
     * }>
     */
    public function buildBatchTableInsights(array $userIds, ?string $startDate = null, ?string $endDate = null): array
    {
        if ($userIds === []) {
            return [];
        }

        $query = AuditLog::whereIn('user_id', $userIds)
            ->selectRaw('user_id, action, auditable_type, module, COUNT(*) as agg_count')
            ->groupBy('user_id', 'action', 'auditable_type', 'module');

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $grouped = $query->get();

        $perUser = [];
        foreach ($userIds as $id) {
            $perUser[$id] = [];
        }

        foreach ($grouped as $row) {
            $uid = (int) $row->user_id;
            $dimKey = AuditLogPresenterService::inferModule($row->action, $row->auditable_type, $row->module);
            $perUser[$uid][$dimKey] = ($perUser[$uid][$dimKey] ?? 0) + (int) $row->agg_count;
        }

        $priorLoginUserIds = [];
        if ($startDate) {
            $priorLoginUserIds = AuditLog::whereIn('user_id', $userIds)
                ->whereIn('action', AuditLog::LOGIN_ACTIONS)
                ->whereDate('created_at', '<', $startDate)
                ->distinct()
                ->pluck('user_id')
                ->flip()
                ->all();
        }

        $insights = [];
        foreach ($perUser as $uid => $counts) {
            arsort($counts);
            $badges = [];
            foreach ($counts as $dimKey => $count) {
                $meta = AuditLogPresenterService::DIMENSIONS[$dimKey] ?? AuditLogPresenterService::DIMENSIONS['admin_system'];
                $badges[] = [
                    'key' => $dimKey,
                    'short' => $meta['short'],
                    'color' => $meta['color'],
                    'count' => $count,
                ];
            }
            $insights[$uid] = [
                'dimensions' => array_slice($badges, 0, 4),
                'has_prior_login' => isset($priorLoginUserIds[$uid]),
            ];
        }

        return $insights;
    }

    /**
     * Explain concisely why a user might show 0 logins inside the selected window while having actions.
     */
    private function resolveSessionContextNote(
        User $user,
        int $loginCount,
        int $systemActionsCount,
        int $adminSwitchCount,
        ?string $startDate
    ): ?string {
        if ($loginCount > 0 || ($systemActionsCount === 0 && $adminSwitchCount === 0)) {
            return null;
        }

        if ($adminSwitchCount > 0 && $systemActionsCount >= 0) {
            return 'Seluruh aktivitas pada periode ini dijalankan melalui fitur Switch Role / Simulasi Admin (bukan login mandiri oleh pemilik akun).';
        }

        if ($startDate) {
            $hasPriorLogin = AuditLog::where('user_id', $user->id)
                ->whereIn('action', AuditLog::LOGIN_ACTIONS)
                ->whereDate('created_at', '<', $startDate)
                ->exists();

            if ($hasPriorLogin) {
                return 'Pengguna login sebelum tanggal filter ('.Carbon::parse($startDate)->format('d/m/Y').') dan tetap aktif bekerja menggunakan sesi berkelanjutan / cookie Ingat Saya.';
            }
        }

        if (! empty($user->remember_token)) {
            return 'Pengguna mengakses sistem menggunakan sesi berkelanjutan "Ingat Saya" (Remember Me) atau sesi lama yang dibuat sebelum pencatatan otomatis login sesi.';
        }

        return 'Aktivitas terekam dari sesi aktif yang sudah masuk sebelumnya atau diproses oleh alur sistem terkait.';
    }

    /**
     * Gather tangible completed work items directly from domain tables (LMS, CBT, Kurnas, Attendance, etc.).
     *
     * @return array<int, array{
     *     category: string,
     *     label: string,
     *     count: int,
     *     unit: string,
     *     color: string,
     *     details: array<int, string>
     * }>
     */
    private function collectDomainWorkCards(User $user, ?string $startDate, ?string $endDate): array
    {
        $cards = [];
        $applyDates = function ($query, string $column = 'created_at') use ($startDate, $endDate): void {
            if ($startDate) {
                $query->whereDate($column, '>=', $startDate);
            }
            if ($endDate) {
                $query->whereDate($column, '<=', $endDate);
            }
        };

        try {
            // 1. Jika Siswa
            if ($user->student) {
                $studentId = $user->student->id;

                $attQuery = Attendance::where('student_id', $studentId);
                $applyDates($attQuery, 'date');
                $attCount = (clone $attQuery)->count();
                $hadirCount = (clone $attQuery)->whereIn('status', ['HADIR', 'TERLAMBAT', 'hadir', 'terlambat'])->count();
                if ($attCount > 0) {
                    $latestAtt = (clone $attQuery)->latest('date')->take(3)->get(['date', 'status', 'method'])
                        ->map(fn ($a) => ($a->date?->format('d/m/Y') ?? $a->date).' — '.$a->status.' ('.($a->method ?: '-').')')->all();
                    $cards[] = [
                        'category' => 'Presensi',
                        'label' => 'Rekam Presensi Sekolah',
                        'count' => $attCount,
                        'unit' => "kali ({$hadirCount} Hadir/Terlambat)",
                        'color' => 'cyan',
                        'details' => $latestAtt,
                    ];
                }

                $habitQuery = HabitDailyLog::where('student_id', $studentId)->where('is_completed', true);
                $applyDates($habitQuery, 'date');
                $habitCount = (clone $habitQuery)->count();
                if ($habitCount > 0) {
                    $latestHabits = (clone $habitQuery)->latest('date')->take(3)->get(['date', 'activity_name', 'habit_id'])
                        ->map(fn ($h) => ($h->date?->format('d/m/Y') ?? $h->date).' — '.($h->activity_name ?: "Kebiasaan #{$h->habit_id}"))->all();
                    $cards[] = [
                        'category' => 'Pembiasaan',
                        'label' => 'Jurnal 7 Kebiasaan Selesai',
                        'count' => $habitCount,
                        'unit' => 'jurnal terisi',
                        'color' => 'teal',
                        'details' => $latestHabits,
                    ];
                }

                $lmsAttQuery = LmsSubjectAttendanceLog::where('student_id', $studentId);
                $applyDates($lmsAttQuery, 'created_at');
                $lmsAttCount = (clone $lmsAttQuery)->count();
                if ($lmsAttCount > 0) {
                    $cards[] = [
                        'category' => 'LMS',
                        'label' => 'Presensi Mata Pelajaran LMS',
                        'count' => $lmsAttCount,
                        'unit' => 'pertemuan tercatat',
                        'color' => 'indigo',
                        'details' => [],
                    ];
                }

                $subQuery = LmsAssignmentSubmission::with('assignment:id,title')->where('student_id', $studentId);
                $applyDates($subQuery, 'created_at');
                $subCount = (clone $subQuery)->count();
                if ($subCount > 0) {
                    $latestSubs = (clone $subQuery)->latest()->take(3)->get()
                        ->map(fn ($s) => ($s->assignment?->title ?? 'Tugas LMS').($s->score !== null ? " (Nilai: {$s->score})" : ' (Terkumpul)'))->all();
                    $cards[] = [
                        'category' => 'LMS',
                        'label' => 'Tugas LMS Dikumpulkan',
                        'count' => $subCount,
                        'unit' => 'tugas',
                        'color' => 'indigo',
                        'details' => $latestSubs,
                    ];
                }

                $quizQuery = LmsQuizAttempt::with('quiz:id,title')->where('student_id', $studentId)->whereNotNull('completed_at');
                $applyDates($quizQuery, 'completed_at');
                $quizCount = (clone $quizQuery)->count();
                if ($quizCount > 0) {
                    $latestQuizzes = (clone $quizQuery)->latest('completed_at')->take(3)->get()
                        ->map(fn ($q) => ($q->quiz?->title ?? 'Kuis LMS')." (Skor: {$q->score})")->all();
                    $cards[] = [
                        'category' => 'LMS',
                        'label' => 'Kuis LMS Diselesaikan',
                        'count' => $quizCount,
                        'unit' => 'kuis',
                        'color' => 'indigo',
                        'details' => $latestQuizzes,
                    ];
                }

                $cbtQuery = CbtSession::with('exam:id,title')->where('student_id', $studentId);
                $applyDates($cbtQuery, 'created_at');
                $cbtCount = (clone $cbtQuery)->count();
                if ($cbtCount > 0) {
                    $latestCbt = (clone $cbtQuery)->latest()->take(3)->get()
                        ->map(fn ($c) => ($c->exam?->title ?? 'Ujian CBT').' — Status: '.strtoupper((string) $c->status).($c->final_grade !== null ? " (Nilai: {$c->final_grade})" : ''))->all();
                    $cards[] = [
                        'category' => 'CBT',
                        'label' => 'Ujian Online (CBT) Diikuti',
                        'count' => $cbtCount,
                        'unit' => 'sesi ujian',
                        'color' => 'violet',
                        'details' => $latestCbt,
                    ];
                }

                $tahfidzStudentCount = QuranTahfidzRecord::where('student_id', $studentId)
                    ->when($startDate, fn ($q) => $q->whereDate('deposit_date', '>=', $startDate))
                    ->when($endDate, fn ($q) => $q->whereDate('deposit_date', '<=', $endDate))
                    ->count();
                if ($tahfidzStudentCount > 0) {
                    $cards[] = [
                        'category' => 'Keagamaan',
                        'label' => 'Setoran Hafalan Tahfidz',
                        'count' => $tahfidzStudentCount,
                        'unit' => 'setoran',
                        'color' => 'emerald',
                        'details' => [],
                    ];
                }

                $achCount = Achievement::where('student_id', $studentId)->count();
                $vioCount = Violation::where('student_id', $studentId)->count();
                if ($achCount > 0 || $vioCount > 0) {
                    $cards[] = [
                        'category' => 'Kesiswaan',
                        'label' => 'Catatan Prestasi / Tata Tertib',
                        'count' => $achCount + $vioCount,
                        'unit' => "{$achCount} Prestasi, {$vioCount} Pelanggaran",
                        'color' => 'amber',
                        'details' => [],
                    ];
                }
            }

            // 2. Jika Guru / Pendidik / Pembina / Wali Kelas
            if ($user->teacher) {
                $teacherId = $user->teacher->id;
                $courseClassIds = CourseClass::where('teacher_id', $teacherId)->pluck('id')->all();

                if ($courseClassIds !== []) {
                    $matQuery = LmsMaterial::whereIn('course_class_id', $courseClassIds);
                    $applyDates($matQuery, 'created_at');
                    $matCount = (clone $matQuery)->count();

                    $assignQuery = LmsAssignment::whereIn('course_class_id', $courseClassIds);
                    $applyDates($assignQuery, 'created_at');
                    $assignCount = (clone $assignQuery)->count();

                    $quizQuery = LmsQuiz::whereIn('course_class_id', $courseClassIds);
                    $applyDates($quizQuery, 'created_at');
                    $quizCount = (clone $quizQuery)->count();

                    $totalLmsItems = $matCount + $assignCount + $quizCount;
                    if ($totalLmsItems > 0 || count($courseClassIds) > 0) {
                        $details = array_filter([
                            $matCount > 0 ? "{$matCount} Materi ajar dipublikasikan" : null,
                            $assignCount > 0 ? "{$assignCount} Tugas LMS dibuat" : null,
                            $quizCount > 0 ? "{$quizCount} Kuis LMS dibuat" : null,
                        ]);
                        $cards[] = [
                            'category' => 'LMS',
                            'label' => 'Pengelolaan Konten LMS ('.count($courseClassIds).' Kelas)',
                            'count' => $totalLmsItems,
                            'unit' => 'item pembelajaran',
                            'color' => 'indigo',
                            'details' => $details !== [] ? array_values($details) : ['Mengampu '.count($courseClassIds).' kelas pembelajaran aktif'],
                        ];
                    }

                    $kurnasScoreQuery = KurnasCourseScore::whereIn('course_class_id', $courseClassIds);
                    $applyDates($kurnasScoreQuery, 'updated_at');
                    $kurnasScoreCount = $kurnasScoreQuery->count();
                    if ($kurnasScoreCount > 0) {
                        $cards[] = [
                            'category' => 'Rapor Kurnas',
                            'label' => 'Input Nilai Rapor Mapel',
                            'count' => $kurnasScoreCount,
                            'unit' => 'nilai siswa terisi',
                            'color' => 'blue',
                            'details' => [],
                        ];
                    }
                }

                $lmsSessQuery = LmsSubjectAttendance::where('created_by', $user->id);
                $applyDates($lmsSessQuery, 'meeting_date');
                $lmsSessCount = $lmsSessQuery->count();
                if ($lmsSessCount > 0) {
                    $cards[] = [
                        'category' => 'LMS',
                        'label' => 'Sesi Presensi Mapel Dibuka',
                        'count' => $lmsSessCount,
                        'unit' => 'sesi pertemuan',
                        'color' => 'cyan',
                        'details' => [],
                    ];
                }

                $journalQuery = TeachingJournal::where('teacher_id', $teacherId);
                $applyDates($journalQuery, 'date');
                $journalCount = (clone $journalQuery)->count();
                if ($journalCount > 0) {
                    $latestJournals = (clone $journalQuery)->latest('date')->take(3)->get(['date', 'topic'])
                        ->map(fn ($j) => ($j->date?->format('d/m/Y') ?? $j->date).' — '.($j->topic ?: 'Jurnal Mengajar'))->all();
                    $cards[] = [
                        'category' => 'Kurikulum',
                        'label' => 'Jurnal Mengajar Guru',
                        'count' => $journalCount,
                        'unit' => 'pertemuan terisi',
                        'color' => 'blue',
                        'details' => $latestJournals,
                    ];
                }

                $rppQuery = LessonPlan::where('teacher_id', $teacherId);
                $applyDates($rppQuery, 'created_at');
                $rppCount = (clone $rppQuery)->count();

                $tpQuery = LearningObjective::where('teacher_id', $teacherId);
                $applyDates($tpQuery, 'created_at');
                $tpCount = (clone $tpQuery)->count();

                $bankQuery = QuestionBank::where('teacher_id', $teacherId);
                $applyDates($bankQuery, 'created_at');
                $bankCount = (clone $bankQuery)->count();

                if ($rppCount + $tpCount + $bankCount > 0) {
                    $cards[] = [
                        'category' => 'Kurikulum',
                        'label' => 'Perangkat Ajar & Bank Soal',
                        'count' => $rppCount + $tpCount + $bankCount,
                        'unit' => "{$rppCount} RPP/Modul, {$tpCount} TP, {$bankCount} Soal",
                        'color' => 'blue',
                        'details' => [],
                    ];
                }

                $cbtExamQuery = CbtExam::where(function ($q) use ($teacherId, $user) {
                    $q->where('teacher_id', $teacherId)->orWhere('created_by', $user->id);
                });
                $applyDates($cbtExamQuery, 'created_at');
                $cbtExamCount = (clone $cbtExamQuery)->count();
                if ($cbtExamCount > 0) {
                    $examIds = (clone $cbtExamQuery)->pluck('id');
                    $qCount = CbtExamQuestion::whereIn('cbt_exam_id', $examIds)->count();
                    $examNames = (clone $cbtExamQuery)->latest()->take(3)->pluck('title')->all();
                    $cards[] = [
                        'category' => 'CBT',
                        'label' => 'Ujian Online (CBT) Dikelola',
                        'count' => $cbtExamCount,
                        'unit' => "ujian ({$qCount} butir soal)",
                        'color' => 'violet',
                        'details' => $examNames,
                    ];
                }

                if ($user->teacher->homeroomClass) {
                    $homeroomCount = KurnasHomeroomRecord::where('school_class_id', $user->teacher->homeroomClass->id)
                        ->when($startDate, fn ($q) => $q->whereDate('updated_at', '>=', $startDate))
                        ->when($endDate, fn ($q) => $q->whereDate('updated_at', '<=', $endDate))
                        ->count();
                    if ($homeroomCount > 0) {
                        $cards[] = [
                            'category' => 'Rapor Kurnas',
                            'label' => 'Catatan Wali Kelas ('.$user->teacher->homeroomClass->name.')',
                            'count' => $homeroomCount,
                            'unit' => 'data siswa',
                            'color' => 'blue',
                            'details' => [],
                        ];
                    }
                }

                $ledExtraIds = $user->teacher->ledExtracurriculars->pluck('id')->all();
                if ($ledExtraIds !== []) {
                    $extraScoreCount = KurnasExtracurricularScore::whereIn('extracurricular_id', $ledExtraIds)
                        ->when($startDate, fn ($q) => $q->whereDate('updated_at', '>=', $startDate))
                        ->when($endDate, fn ($q) => $q->whereDate('updated_at', '<=', $endDate))
                        ->count();
                    if ($extraScoreCount > 0) {
                        $cards[] = [
                            'category' => 'Rapor Kurnas',
                            'label' => 'Penilaian Ekstrakurikuler',
                            'count' => $extraScoreCount,
                            'unit' => 'nilai ekstra diinput',
                            'color' => 'blue',
                            'details' => [],
                        ];
                    }
                }
            }

            // 3. Lintas Peran (Wali/Guru/Admin/Wakasek/BK/TU/Siswa)
            $gradedAssignCount = LmsAssignmentSubmission::where('graded_by', $user->id)
                ->when($startDate, fn ($q) => $q->whereDate('graded_at', '>=', $startDate))
                ->when($endDate, fn ($q) => $q->whereDate('graded_at', '<=', $endDate))
                ->count();
            if ($gradedAssignCount > 0) {
                $cards[] = [
                    'category' => 'LMS',
                    'label' => 'Koreksi Tugas Siswa LMS',
                    'count' => $gradedAssignCount,
                    'unit' => 'tugas dinilai',
                    'color' => 'indigo',
                    'details' => [],
                ];
            }

            $tahfidzExaminerCount = QuranTahfidzRecord::where('examiner_id', $user->id)
                ->when($startDate, fn ($q) => $q->whereDate('deposit_date', '>=', $startDate))
                ->when($endDate, fn ($q) => $q->whereDate('deposit_date', '<=', $endDate))
                ->count();
            if ($tahfidzExaminerCount > 0) {
                $cards[] = [
                    'category' => 'Keagamaan',
                    'label' => 'Pengujian Setoran Tahfidz',
                    'count' => $tahfidzExaminerCount,
                    'unit' => 'setoran siswa diuji',
                    'color' => 'emerald',
                    'details' => [],
                ];
            }

            $tadarusCount = QuranTadarusLog::where('user_id', $user->id)
                ->when($startDate, fn ($q) => $q->whereDate('reading_date', '>=', $startDate))
                ->when($endDate, fn ($q) => $q->whereDate('reading_date', '<=', $endDate))
                ->count();
            if ($tadarusCount > 0) {
                $cards[] = [
                    'category' => 'Keagamaan',
                    'label' => 'Aktivitas Tadarus Al-Qur\'an',
                    'count' => $tadarusCount,
                    'unit' => 'sesi tadarus',
                    'color' => 'emerald',
                    'details' => [],
                ];
            }

            $bkQuery = BkCounselingSession::where('counselor_id', $user->id);
            $applyDates($bkQuery, 'date');
            $bkCount = $bkQuery->count();
            if ($bkCount > 0) {
                $cards[] = [
                    'category' => 'BK',
                    'label' => 'Layanan Konseling BK',
                    'count' => $bkCount,
                    'unit' => 'sesi konseling',
                    'color' => 'fuchsia',
                    'details' => [],
                ];
            }

            $verifiedDisciplineCount = Achievement::where('verified_by', $user->id)->count()
                + Violation::where('verified_by', $user->id)->count();
            if ($verifiedDisciplineCount > 0) {
                $cards[] = [
                    'category' => 'Kesiswaan',
                    'label' => 'Verifikasi Prestasi & Pelanggaran',
                    'count' => $verifiedDisciplineCount,
                    'unit' => 'catatan diverifikasi',
                    'color' => 'amber',
                    'details' => [],
                ];
            }

            $approvedAttendanceCount = Attendance::where('approved_by', $user->id)->count();
            if ($approvedAttendanceCount > 0) {
                $cards[] = [
                    'category' => 'Presensi',
                    'label' => 'Persetujuan Izin / Presensi Siswa',
                    'count' => $approvedAttendanceCount,
                    'unit' => 'persetujuan',
                    'color' => 'cyan',
                    'details' => [],
                ];
            }

            if ($user->hasAnyRole(['wakasek_kurikulum', 'super_admin', 'admin'])) {
                $cpCreated = LearningOutcome::where('created_by', $user->id)->count();
                $kokCount = KurnasCocurricularScore::when($startDate, fn ($q) => $q->whereDate('updated_at', '>=', $startDate))
                    ->when($endDate, fn ($q) => $q->whereDate('updated_at', '<=', $endDate))
                    ->count();
                if ($cpCreated > 0 || $kokCount > 0) {
                    $cards[] = [
                        'category' => 'Kurikulum',
                        'label' => 'Kurikulum & Kokurikuler Kurnas',
                        'count' => $cpCreated + $kokCount,
                        'unit' => "{$cpCreated} CP dibuat, {$kokCount} nilai kokurikuler",
                        'color' => 'blue',
                        'details' => [],
                    ];
                }
            }

            $libCount = LibraryLoan::where(function ($q) use ($user) {
                $q->where('user_id', $user->id)->orWhere('approved_by', $user->id);
            })->count();
            if ($libCount > 0) {
                $cards[] = [
                    'category' => 'Perpustakaan',
                    'label' => 'Transaksi Peminjaman Buku',
                    'count' => $libCount,
                    'unit' => 'peminjaman/persetujuan',
                    'color' => 'sky',
                    'details' => [],
                ];
            }
        } catch (\Throwable) {
            // Abaikan tabel opsional jika skema belum termigrasi di lingkungan tertentu.
        }

        return $cards;
    }

    private function simplifyUserAgent(?string $ua): string
    {
        if (! $ua) {
            return 'Perangkat Tidak Diketahui';
        }

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Microsoft Edge',
            str_contains($ua, 'Chrome/') => 'Google Chrome',
            str_contains($ua, 'Firefox/') => 'Mozilla Firefox',
            str_contains($ua, 'Safari/') && ! str_contains($ua, 'Chrome/') => 'Safari',
            default => 'Browser Lainnya',
        };

        $os = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'OS Lain',
        };

        return "{$browser} ({$os})";
    }
}
