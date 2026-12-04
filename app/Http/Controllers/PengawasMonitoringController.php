<?php

namespace App\Http\Controllers;

use App\Models\AcademicSupervision;
use App\Models\AcademicYear;
use App\Models\Achievement;
use App\Models\Asset;
use App\Models\AssetDisposal;
use App\Models\AssetMaintenance;
use App\Models\Attendance;
use App\Models\BkAkpd;
use App\Models\BkCaseConference;
use App\Models\BkConsultation;
use App\Models\BkCounselingSession;
use App\Models\BkHomeVisit;
use App\Models\BkParentCall;
use App\Models\BkPsychologicalTestResult;
use App\Models\BkReferral;
use App\Models\BkRpl;
use App\Models\BkSociometry;
use App\Models\BkTracerAlumnus;
use App\Models\Budget;
use App\Models\CashTransaction;
use App\Models\CbtExam;
use App\Models\CbtSession;
use App\Models\CbtViolation;
use App\Models\CourseClass;
use App\Models\Disposition;
use App\Models\EarlyLeaveRequest;
use App\Models\Election;
use App\Models\Employee;
use App\Models\EmployeeLeave;
use App\Models\Extracurricular;
use App\Models\Good;
use App\Models\Guest;
use App\Models\GuidanceRecord;
use App\Models\Habit;
use App\Models\HabitDailyLog;
use App\Models\IncomingLetter;
use App\Models\KurnasCocurricularProject;
use App\Models\KurnasCocurricularScore;
use App\Models\KurnasCourseScore;
use App\Models\KurnasExtracurricularScore;
use App\Models\KurnasHomeroomRecord;
use App\Models\LessonPlan;
use App\Models\LibraryBook;
use App\Models\LibraryCategory;
use App\Models\LibraryLoan;
use App\Models\LibraryMember;
use App\Models\LibraryVisitor;
use App\Models\LmsAssignment;
use App\Models\LmsCourseTeacherReflection;
use App\Models\LmsMaterial;
use App\Models\LmsQuiz;
use App\Models\MeetingNote;
use App\Models\OutgoingLetter;
use App\Models\QuranTadarusLog;
use App\Models\QuranTahfidzRecord;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\SchoolExitPermit;
use App\Models\Sppd;
use App\Models\Student;
use App\Models\StudentAiRaport;
use App\Models\TaxRecord;
use App\Models\Teacher;
use App\Models\TeachingJournal;
use App\Models\Violation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PengawasMonitoringController extends Controller
{
    /**
     * 1. Monitoring Bidang Kesiswaan (Read-Only):
     * Kehadiran, Pembinaan SP/Tata Tertib, Prestasi, 7 KAIH, Ekstrakurikuler, Perizinan & OSIS/E-Voting.
     */
    public function kesiswaan(Request $request): View
    {
        $nowWib = Carbon::now('Asia/Jakarta');
        $todayDate = $nowWib->toDateString();
        $monthStart = $nowWib->copy()->startOfMonth()->toDateString();
        $selectedClassId = $request->query('class_id');

        $classes = SchoolClass::withCount(['students' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get();

        $totalStudents = Student::where('is_active', true)->count();

        $attendanceQuery = Attendance::whereDate('date', $todayDate);
        if ($selectedClassId) {
            $attendanceQuery->whereHas('student', fn ($q) => $q->where('class_id', $selectedClassId));
        }
        $todayAttendances = $attendanceQuery->get();
        $attendanceStats = [
            'hadir' => $todayAttendances->where('status', 'HADIR')->count(),
            'terlambat' => $todayAttendances->where('status', 'TERLAMBAT')->count(),
            'izin' => $todayAttendances->where('status', 'IZIN')->count(),
            'sakit' => $todayAttendances->where('status', 'SAKIT')->count(),
            'alpa' => $todayAttendances->where('status', 'ALPA')->count(),
            'total_recorded' => $todayAttendances->count(),
        ];

        $classAttendanceSummary = $classes->map(function (SchoolClass $cls) use ($todayDate) {
            $recs = Attendance::whereDate('date', $todayDate)
                ->whereHas('student', fn ($q) => $q->where('class_id', $cls->id))
                ->get();
            $present = $recs->whereIn('status', ['HADIR', 'TERLAMBAT'])->count();
            $total = max(1, (int) $cls->students_count);

            return [
                'id' => $cls->id,
                'name' => $cls->name,
                'grade' => $cls->grade,
                'total_students' => (int) $cls->students_count,
                'present' => $present,
                'absent' => $recs->whereIn('status', ['IZIN', 'SAKIT', 'ALPA'])->count(),
                'alpa' => $recs->where('status', 'ALPA')->count(),
                'rate' => round(($present / $total) * 100, 1),
            ];
        });

        $recentAchievements = Schema::hasTable('achievements')
            ? Achievement::with(['student.schoolClass', 'item'])
                ->where('status', 'DIVERIFIKASI')
                ->latest('date')
                ->take(10)
                ->get()
            : collect();

        $recentViolations = Schema::hasTable('violations')
            ? Violation::with(['student.schoolClass', 'item'])
                ->where('status', 'DIVERIFIKASI')
                ->latest('date')
                ->take(10)
                ->get()
            : collect();

        $activeGuidanceCases = Schema::hasTable('guidance_records')
            ? GuidanceRecord::with('student.schoolClass')
                ->where('status', 'DALAM_PROSES')
                ->latest('id')
                ->take(10)
                ->get()
            : collect();

        $earlyLeavesMonth = Schema::hasTable('early_leave_requests')
            ? EarlyLeaveRequest::whereDate('created_at', '>=', $monthStart)->count()
            : 0;
        $exitPermitsMonth = Schema::hasTable('school_exit_permits')
            ? SchoolExitPermit::whereDate('created_at', '>=', $monthStart)->count()
            : 0;

        $habits = Schema::hasTable('habits') ? Habit::orderBy('order_number')->get() : collect();
        $habitProgress = $habits->map(function ($habit) use ($todayDate, $totalStudents) {
            $completedToday = Schema::hasTable('habit_daily_logs')
                ? HabitDailyLog::where('habit_id', $habit->id)
                    ->whereDate('date', $todayDate)
                    ->where('is_completed', true)
                    ->count()
                : 0;
            $pct = $totalStudents > 0 ? round(($completedToday / $totalStudents) * 100, 1) : 0.0;

            return [
                'name' => $habit->name,
                'completed' => $completedToday,
                'rate' => min(100, $pct),
            ];
        });

        $extracurriculars = Schema::hasTable('extracurriculars')
            ? Extracurricular::where('is_active', true)->withCount('students')->with('teacher')->orderBy('name')->get()
            : collect();

        $latestElections = Schema::hasTable('elections')
            ? Election::withCount(['candidates', 'participations'])->latest('id')->take(5)->get()
            : collect();

        return view('pengawas.kesiswaan', compact(
            'nowWib',
            'classes',
            'selectedClassId',
            'totalStudents',
            'attendanceStats',
            'classAttendanceSummary',
            'recentAchievements',
            'recentViolations',
            'activeGuidanceCases',
            'earlyLeavesMonth',
            'exitPermitsMonth',
            'habitProgress',
            'extracurriculars',
            'latestElections'
        ));
    }

    /**
     * 2a. Monitoring Kurikulum — Ujian (CBT) (Read-Only).
     */
    public function kurikulumUjian(Request $request): View
    {
        $statusFilter = $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));

        $exams = collect();
        $examStats = [
            'total_exams' => 0,
            'active_or_published' => 0,
            'total_sessions' => 0,
            'finished_sessions' => 0,
            'blocked_sessions' => 0,
            'total_violations' => 0,
            'avg_grade' => 0.0,
        ];
        $recentViolations = collect();

        if (Schema::hasTable('cbt_exams')) {
            $query = CbtExam::with(['subject', 'teacher', 'classes'])
                ->withCount(['questions', 'sessions']);

            if ($statusFilter !== 'all' && $statusFilter !== '') {
                $query->where('status', $statusFilter);
            }

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('exam_code', 'like', "%{$search}%");
                });
            }

            $exams = $query->orderByDesc('start_time')->orderByDesc('id')->get()->map(function (CbtExam $exam) {
                $sessions = Schema::hasTable('cbt_sessions')
                    ? CbtSession::where('cbt_exam_id', $exam->id)->get()
                    : collect();
                $finished = $sessions->whereNotNull('finished_at');
                $passedCount = $finished->filter(fn ($s) => (float) ($s->final_grade ?? 0) >= (float) ($exam->pass_percentage ?? 75))->count();

                $exam->setAttribute('finished_count', $finished->count());
                $exam->setAttribute('blocked_count', $sessions->where('is_blocked', true)->count());
                $exam->setAttribute('avg_score', $finished->isNotEmpty() ? round((float) $finished->avg('final_grade'), 1) : null);
                $exam->setAttribute('passed_count', $passedCount);

                return $exam;
            });

            $allSessionsCount = Schema::hasTable('cbt_sessions') ? CbtSession::count() : 0;
            $finishedSessionsQuery = Schema::hasTable('cbt_sessions') ? CbtSession::whereNotNull('finished_at') : null;

            $examStats = [
                'total_exams' => CbtExam::count(),
                'active_or_published' => CbtExam::whereIn('status', ['published', 'active'])->count(),
                'total_sessions' => $allSessionsCount,
                'finished_sessions' => $finishedSessionsQuery ? (clone $finishedSessionsQuery)->count() : 0,
                'blocked_sessions' => Schema::hasTable('cbt_sessions') ? CbtSession::where('is_blocked', true)->count() : 0,
                'total_violations' => Schema::hasTable('cbt_violations') ? CbtViolation::count() : 0,
                'avg_grade' => $finishedSessionsQuery ? round((float) ((clone $finishedSessionsQuery)->avg('final_grade') ?? 0), 1) : 0.0,
            ];

            if (Schema::hasTable('cbt_violations')) {
                $recentViolations = CbtViolation::with(['session.exam', 'session.student.schoolClass'])
                    ->latest('violation_time')
                    ->take(15)
                    ->get();
            }
        }

        return view('pengawas.kurikulum_ujian', compact(
            'exams',
            'examStats',
            'recentViolations',
            'statusFilter',
            'search'
        ));
    }

    /**
     * 2b. Monitoring Kurikulum — LMS, Jurnal Mengajar, Supervisi & Refleksi Siswa (Read-Only).
     */
    public function kurikulumLms(Request $request): View
    {
        $nowWib = Carbon::now('Asia/Jakarta');
        $monthStart = $nowWib->copy()->startOfMonth()->toDateString();
        $todayDate = $nowWib->toDateString();
        $classFilter = $request->query('class_id');
        $search = trim((string) $request->query('q', ''));

        $classes = SchoolClass::orderBy('name')->get();

        $courseQuery = CourseClass::with(['subject', 'schoolClass', 'teacher'])
            ->withCount(['materials', 'assignments', 'quizzes', 'discussions'])
            ->where('is_active', true);

        if ($classFilter) {
            $courseQuery->where('class_id', $classFilter);
        }
        if ($search !== '') {
            $courseQuery->where(function ($q) use ($search) {
                $q->whereHas('subject', fn ($sq) => $sq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('teacher', fn ($tq) => $tq->where('name', 'like', "%{$search}%"));
            });
        }

        $courseClasses = $courseQuery->orderBy('class_id')->orderBy('id')->get();
        $courseIds = $courseClasses->pluck('id');

        $journalsByCourse = Schema::hasTable('teaching_journals')
            ? TeachingJournal::whereIn('course_class_id', $courseIds)->get()->groupBy('course_class_id')
            : collect();

        $reflectionsByCourse = Schema::hasTable('lms_course_teacher_reflections')
            ? LmsCourseTeacherReflection::whereIn('course_class_id', $courseIds)->get()->groupBy('course_class_id')
            : collect();

        $courseRows = $courseClasses->map(function (CourseClass $cc) use ($journalsByCourse, $reflectionsByCourse) {
            $cJournals = $journalsByCourse->get($cc->id, collect());
            $cRefs = $reflectionsByCourse->get($cc->id, collect());
            $avgTeacherScore = $cRefs->isNotEmpty()
                ? round((float) $cRefs->avg(fn ($r) => $r->averageRating()), 1)
                : null;

            return [
                'course' => $cc,
                'journals_total' => $cJournals->count(),
                'journals_verified' => $cJournals->where('is_verified_by_kurikulum', true)->count(),
                'journals_gps' => $cJournals->whereNotNull('latitude')->count(),
                'reflections_count' => $cRefs->count(),
                'reflections_avg' => $avgTeacherScore,
            ];
        });

        $lmsStats = [
            'total_courses' => CourseClass::where('is_active', true)->count(),
            'total_materials' => Schema::hasTable('lms_materials') ? LmsMaterial::count() : 0,
            'total_assignments' => Schema::hasTable('lms_assignments') ? LmsAssignment::count() : 0,
            'total_quizzes' => Schema::hasTable('lms_quizzes') ? LmsQuiz::count() : 0,
            'lesson_plans_total' => Schema::hasTable('lesson_plans') ? LessonPlan::count() : 0,
            'lesson_plans_approved' => Schema::hasTable('lesson_plans') ? LessonPlan::where('status', 'APPROVED')->count() : 0,
            'journals_month' => Schema::hasTable('teaching_journals')
                ? TeachingJournal::whereDate('date', '>=', $monthStart)->whereDate('date', '<=', $todayDate)->count()
                : 0,
            'journals_verified' => Schema::hasTable('teaching_journals')
                ? TeachingJournal::whereDate('date', '>=', $monthStart)->whereDate('date', '<=', $todayDate)->where('is_verified_by_kurikulum', true)->count()
                : 0,
            'journals_gps_verified' => Schema::hasTable('teaching_journals') && Schema::hasColumn('teaching_journals', 'latitude')
                ? TeachingJournal::whereDate('date', '>=', $monthStart)->whereNotNull('latitude')->count()
                : 0,
            'supervisions_count' => Schema::hasTable('academic_supervisions') ? AcademicSupervision::count() : 0,
            'supervisions_avg' => Schema::hasTable('academic_supervisions')
                ? round((float) (AcademicSupervision::whereNotNull('final_score')->avg('final_score') ?? 0), 1)
                : 0.0,
            'student_reflections_count' => Schema::hasTable('lms_course_teacher_reflections')
                ? LmsCourseTeacherReflection::count()
                : 0,
        ];

        $recentJournals = Schema::hasTable('teaching_journals')
            ? TeachingJournal::with(['courseClass.subject', 'courseClass.schoolClass', 'teacher'])
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->take(12)
                ->get()
            : collect();

        $recentStudentReflections = Schema::hasTable('lms_course_teacher_reflections')
            ? LmsCourseTeacherReflection::with(['courseClass.subject', 'courseClass.schoolClass', 'teacher', 'student'])
                ->orderByDesc('reflection_date')
                ->orderByDesc('id')
                ->take(12)
                ->get()
            : collect();

        return view('pengawas.kurikulum_lms', compact(
            'classes',
            'classFilter',
            'search',
            'courseRows',
            'lmsStats',
            'recentJournals',
            'recentStudentReflections'
        ));
    }

    /**
     * 2c. Monitoring Kurikulum — Rapor Kurikulum Nasional (Read-Only).
     */
    public function kurikulumRapor(Request $request): View
    {
        $academicYears = Schema::hasTable('academic_years')
            ? AcademicYear::orderByDesc('id')->get()
            : collect();
        $activeYear = $academicYears->firstWhere('is_active', true) ?? $academicYears->first();

        $selectedYearId = $request->query('academic_year_id', $activeYear?->id);
        $selectedSemester = (string) $request->query('semester', '1');

        $raporStats = [
            'total_scores' => 0,
            'avg_score' => 0.0,
            'completed_descriptions' => 0,
            'homeroom_records' => 0,
            'p5_projects' => 0,
            'p5_scores' => 0,
            'extra_scores' => 0,
            'ai_raports' => 0,
        ];

        $classProgress = collect();
        $subjectStats = collect();

        $classes = SchoolClass::withCount(['students' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get();

        if (Schema::hasTable('kurnas_course_scores')) {
            $scoresQuery = KurnasCourseScore::query()
                ->when($selectedYearId, fn ($q) => $q->where('academic_year_id', $selectedYearId))
                ->when($selectedSemester !== '', fn ($q) => $q->where('semester', $selectedSemester));

            $allScores = $scoresQuery->with(['courseClass.subject', 'courseClass.schoolClass', 'courseClass.teacher'])->get();

            $raporStats['total_scores'] = $allScores->count();
            $raporStats['avg_score'] = $allScores->isNotEmpty() ? round((float) $allScores->avg('score'), 1) : 0.0;
            $raporStats['completed_descriptions'] = $allScores->filter(fn ($s) => ! empty($s->full_description))->count();

            $subjectStats = $allScores->groupBy('course_class_id')->map(function ($group) {
                $cc = $group->first()?->courseClass;
                $kktp = $cc?->getEffectiveKktp() ?? 75;
                $belowKktp = $group->filter(fn ($item) => (float) ($item->score ?? 0) < $kktp)->count();

                return [
                    'subject' => $cc?->subject?->name ?? 'Mapel',
                    'class_name' => $cc?->schoolClass?->name ?? '-',
                    'teacher_name' => $cc?->teacher?->name ?? '-',
                    'entries' => $group->count(),
                    'avg_score' => round((float) $group->avg('score'), 1),
                    'kktp' => $kktp,
                    'below_kktp' => $belowKktp,
                ];
            })->values();
        }

        if (Schema::hasTable('kurnas_homeroom_records')) {
            $homeroomQuery = KurnasHomeroomRecord::query()
                ->when($selectedYearId, fn ($q) => $q->where('academic_year_id', $selectedYearId))
                ->when($selectedSemester !== '', fn ($q) => $q->where('semester', $selectedSemester));
            $homeroomRecords = $homeroomQuery->get()->groupBy('school_class_id');
            $raporStats['homeroom_records'] = $homeroomQuery->count();

            $classProgress = $classes->map(function (SchoolClass $cls) use ($homeroomRecords) {
                $recs = $homeroomRecords->get($cls->id, collect());
                $studentsCount = max(1, (int) $cls->students_count);

                return [
                    'class_name' => $cls->name,
                    'grade' => $cls->grade,
                    'total_students' => (int) $cls->students_count,
                    'homeroom_filled' => $recs->count(),
                    'completion_pct' => min(100, round(($recs->count() / $studentsCount) * 100, 1)),
                ];
            });
        }

        $raporStats['p5_projects'] = Schema::hasTable('kurnas_cocurricular_projects') ? KurnasCocurricularProject::count() : 0;
        $raporStats['p5_scores'] = Schema::hasTable('kurnas_cocurricular_scores') ? KurnasCocurricularScore::count() : 0;
        $raporStats['extra_scores'] = Schema::hasTable('kurnas_extracurricular_scores') ? KurnasExtracurricularScore::count() : 0;
        $raporStats['ai_raports'] = Schema::hasTable('student_ai_raports') ? StudentAiRaport::count() : 0;

        return view('pengawas.kurikulum_rapor', compact(
            'academicYears',
            'selectedYearId',
            'selectedSemester',
            'raporStats',
            'classProgress',
            'subjectStats'
        ));
    }

    /**
     * 3. Monitoring Bimbingan & Konseling (BP/BK) — Agregat & Supervisi Mutu Layanan (Read-Only).
     */
    public function bk(): View
    {
        $nowWib = Carbon::now('Asia/Jakarta');
        $monthStart = $nowWib->copy()->startOfMonth()->toDateString();

        $bkMetrics = [
            'counseling_total' => Schema::hasTable('bk_counseling_sessions') ? BkCounselingSession::count() : 0,
            'counseling_month' => Schema::hasTable('bk_counseling_sessions') ? BkCounselingSession::whereDate('date', '>=', $monthStart)->count() : 0,
            'home_visits' => Schema::hasTable('bk_home_visits') ? BkHomeVisit::count() : 0,
            'parent_calls' => Schema::hasTable('bk_parent_calls') ? BkParentCall::count() : 0,
            'case_conferences' => Schema::hasTable('bk_case_conferences') ? BkCaseConference::count() : 0,
            'referrals' => Schema::hasTable('bk_referrals') ? BkReferral::count() : 0,
            'curhat_total' => Schema::hasTable('bk_consultations') ? BkConsultation::count() : 0,
            'curhat_resolved' => Schema::hasTable('bk_consultations') ? BkConsultation::whereIn('status', ['resolved', 'closed', 'selesai'])->count() : 0,
            'akpd_active' => Schema::hasTable('bk_akpds') ? BkAkpd::where('is_active', true)->count() : 0,
            'sociometry_count' => Schema::hasTable('bk_sociometries') ? BkSociometry::count() : 0,
            'psych_tests' => Schema::hasTable('bk_psychological_test_results') ? BkPsychologicalTestResult::count() : 0,
            'rpl_count' => Schema::hasTable('bk_rpls') ? BkRpl::count() : 0,
            'tracer_count' => Schema::hasTable('bk_tracer_alumni') ? BkTracerAlumnus::count() : 0,
        ];

        $fieldBreakdown = Schema::hasTable('bk_counseling_sessions')
            ? BkCounselingSession::selectRaw('field_of_service, count(*) as total')
                ->groupBy('field_of_service')
                ->pluck('total', 'field_of_service')
            : collect();

        $recentSessions = Schema::hasTable('bk_counseling_sessions')
            ? BkCounselingSession::with(['student.schoolClass', 'counselor'])
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->take(15)
                ->get()
            : collect();

        $recentHomeVisits = Schema::hasTable('bk_home_visits')
            ? BkHomeVisit::with(['student.schoolClass', 'counselor'])
                ->orderByDesc('visit_date')
                ->take(8)
                ->get()
            : collect();

        $recentParentCalls = Schema::hasTable('bk_parent_calls')
            ? BkParentCall::with(['student.schoolClass', 'counselor'])
                ->orderByDesc('call_date')
                ->take(8)
                ->get()
            : collect();

        return view('pengawas.bk', compact(
            'bkMetrics',
            'fieldBreakdown',
            'recentSessions',
            'recentHomeVisits',
            'recentParentCalls'
        ));
    }

    /**
     * 4. Monitoring Perpustakaan & Gerakan Literasi Sekolah (Read-Only).
     */
    public function perpustakaan(): View
    {
        $nowWib = Carbon::now('Asia/Jakarta');
        $todayStart = $nowWib->copy()->startOfDay();
        $monthStart = $nowWib->copy()->startOfMonth()->startOfDay();
        $todayDate = $nowWib->toDateString();

        $libraryStats = [
            'total_titles' => Schema::hasTable('library_books') ? LibraryBook::where('is_active', true)->count() : 0,
            'total_copies' => Schema::hasTable('library_books') ? (int) LibraryBook::where('is_active', true)->sum('total_copies') : 0,
            'available_copies' => Schema::hasTable('library_books') ? (int) LibraryBook::where('is_active', true)->sum('available_copies') : 0,
            'digital_ebooks' => Schema::hasTable('library_books') ? LibraryBook::where('is_active', true)->where(fn ($q) => $q->where('is_ebook', true)->orWhere('is_digital_flip', true))->count() : 0,
            'total_members' => Schema::hasTable('library_members') ? LibraryMember::where('is_active', true)->count() : 0,
            'visitors_today' => Schema::hasTable('library_visitors') ? LibraryVisitor::where('visited_at', '>=', $todayStart)->count() : 0,
            'visitors_month' => Schema::hasTable('library_visitors') ? LibraryVisitor::where('visited_at', '>=', $monthStart)->count() : 0,
            'active_loans' => Schema::hasTable('library_loans') ? LibraryLoan::whereIn('status', ['borrowed', 'active', 'approved', 'dipinjam'])->count() : 0,
            'overdue_loans' => Schema::hasTable('library_loans')
                ? LibraryLoan::whereIn('status', ['borrowed', 'active', 'approved', 'dipinjam'])
                    ->whereDate('due_date', '<', $todayDate)
                    ->whereNull('return_date')
                    ->count()
                : 0,
        ];

        $categories = Schema::hasTable('library_categories')
            ? LibraryCategory::withCount('books')->orderBy('name')->get()
            : collect();

        $popularBooks = Schema::hasTable('library_books')
            ? LibraryBook::with('category')
                ->where('is_active', true)
                ->orderByDesc('loans_count')
                ->orderByDesc('views_count')
                ->take(10)
                ->get()
            : collect();

        $recentLoans = Schema::hasTable('library_loans')
            ? LibraryLoan::with(['book', 'member'])
                ->latest('id')
                ->take(12)
                ->get()
            : collect();

        return view('pengawas.perpustakaan', compact(
            'libraryStats',
            'categories',
            'popularBooks',
            'recentLoans'
        ));
    }

    /**
     * 5. Monitoring Tadarus & Tahfidz Al-Qur'an Seluruh Unsur Sekolah (Read-Only).
     */
    public function tadarus(): View
    {
        $nowWib = Carbon::now('Asia/Jakarta');
        $todayDate = $nowWib->toDateString();
        $monthStart = $nowWib->copy()->startOfMonth()->toDateString();

        $tadarusSummary = [
            'today_sessions' => 0,
            'today_ayahs' => 0,
            'month_sessions' => 0,
            'month_ayahs' => 0,
            'verified_count' => 0,
            'approved_count' => 0,
            'flagged_count' => 0,
            'pending_manual_count' => 0,
        ];

        $groupStats = collect();
        $recentLogs = collect();
        $classLeaderboard = collect();

        if (Schema::hasTable('quran_tadarus_logs')) {
            $validStatuses = QuranTadarusLog::countedStatuses();

            $todayValid = QuranTadarusLog::whereDate('reading_date', $todayDate)->whereIn('verification_status', $validStatuses);
            $monthValid = QuranTadarusLog::whereDate('reading_date', '>=', $monthStart)
                ->whereDate('reading_date', '<=', $todayDate)
                ->whereIn('verification_status', $validStatuses);

            $tadarusSummary = [
                'today_sessions' => (clone $todayValid)->count(),
                'today_ayahs' => (int) (clone $todayValid)->sum('total_ayahs'),
                'month_sessions' => (clone $monthValid)->count(),
                'month_ayahs' => (int) (clone $monthValid)->sum('total_ayahs'),
                'verified_count' => QuranTadarusLog::where('verification_status', QuranTadarusLog::STATUS_VERIFIED)->count(),
                'approved_count' => QuranTadarusLog::where('verification_status', QuranTadarusLog::STATUS_APPROVED)->count(),
                'flagged_count' => QuranTadarusLog::where('verification_status', QuranTadarusLog::STATUS_FLAGGED)->count(),
                'pending_manual_count' => QuranTadarusLog::where('verification_status', QuranTadarusLog::STATUS_PENDING_MANUAL)->count(),
            ];

            $groupLabels = QuranTadarusLog::participantGroupLabels();
            $groupStats = collect($groupLabels)->map(function (string $label, string $groupKey) use ($monthStart, $todayDate, $validStatuses) {
                $q = QuranTadarusLog::where('participant_group', $groupKey)
                    ->whereDate('reading_date', '>=', $monthStart)
                    ->whereDate('reading_date', '<=', $todayDate)
                    ->whereIn('verification_status', $validStatuses);

                return [
                    'key' => $groupKey,
                    'label' => $label,
                    'participants' => (clone $q)->distinct('user_id')->count('user_id'),
                    'sessions' => (clone $q)->count(),
                    'ayahs' => (int) (clone $q)->sum('total_ayahs'),
                ];
            })->values();

            $classLeaderboard = QuranTadarusLog::whereNotNull('school_class_id')
                ->whereDate('reading_date', '>=', $monthStart)
                ->whereIn('verification_status', $validStatuses)
                ->with('schoolClass')
                ->get()
                ->groupBy('school_class_id')
                ->map(fn ($items) => [
                    'class_name' => $items->first()?->schoolClass?->name ?? 'Rombel',
                    'students_count' => $items->pluck('user_id')->unique()->count(),
                    'ayahs' => (int) $items->sum('total_ayahs'),
                    'sessions' => $items->count(),
                ])
                ->sortByDesc('ayahs')
                ->take(10)
                ->values();

            $recentLogs = QuranTadarusLog::with(['user', 'schoolClass'])
                ->orderByDesc('reading_date')
                ->orderByDesc('id')
                ->take(15)
                ->get();
        }

        $tahfidzSummary = [
            'total_deposits' => Schema::hasTable('quran_tahfidz_records') ? QuranTahfidzRecord::count() : 0,
            'passed_deposits' => Schema::hasTable('quran_tahfidz_records') ? QuranTahfidzRecord::where('overall_grade', 'Lulus')->count() : 0,
        ];

        return view('pengawas.tadarus', compact(
            'nowWib',
            'tadarusSummary',
            'groupStats',
            'classLeaderboard',
            'recentLogs',
            'tahfidzSummary'
        ));
    }

    /**
     * 6. Monitoring Administrasi Ketatausahaan (Kepegawaian, Persuratan, Sarpras, Keuangan, Tamu — Read-Only).
     */
    public function ketatausahaan(): View
    {
        $nowWib = Carbon::now('Asia/Jakarta');
        $todayDate = $nowWib->toDateString();
        $monthStart = $nowWib->copy()->startOfMonth()->toDateString();

        // 1. Kepegawaian (PTK)
        $teachersCount = Teacher::where('is_active', true)
            ->where(fn ($q) => $q->where('employment_type', 'Guru')->orWhereNull('employment_type'))
            ->count();
        $employeesTotal = Schema::hasTable('employees') ? Employee::where('is_active', true)->count() : 0;
        $tendikCount = Schema::hasTable('employees')
            ? Employee::where('is_active', true)->where('employment_type', 'Tenaga Kependidikan')->count()
            : 0;
        if ($tendikCount === 0) {
            $tendikCount = Teacher::where('is_active', true)->where('employment_type', 'Tenaga Kependidikan')->count();
        }

        $hrStats = [
            'teachers_active' => $teachersCount,
            'tendik_active' => $tendikCount,
            'employees_total' => $employeesTotal,
            'certified_count' => Schema::hasTable('employees') ? Employee::where('is_active', true)->where('is_certified', true)->count() : 0,
            'leaves_pending' => Schema::hasTable('employee_leaves') ? EmployeeLeave::where('status', 'pending')->count() : 0,
            'leaves_approved' => Schema::hasTable('employee_leaves') ? EmployeeLeave::where('status', 'approved')->count() : 0,
        ];
        $employmentBreakdown = Schema::hasTable('employees')
            ? Employee::where('is_active', true)
                ->selectRaw("COALESCE(employment_status, 'Lainnya') as status_label, count(*) as total")
                ->groupBy('employment_status')
                ->pluck('total', 'status_label')
            : collect();

        // 2. Persuratan & Tamu
        $mailStats = [
            'incoming_total' => Schema::hasTable('incoming_letters') ? IncomingLetter::count() : 0,
            'incoming_month' => Schema::hasTable('incoming_letters') ? IncomingLetter::whereDate('received_date', '>=', $monthStart)->count() : 0,
            'outgoing_total' => Schema::hasTable('outgoing_letters') ? OutgoingLetter::count() : 0,
            'outgoing_month' => Schema::hasTable('outgoing_letters') ? OutgoingLetter::whereDate('letter_date', '>=', $monthStart)->count() : 0,
            'dispositions_pending' => Schema::hasTable('dispositions') ? Disposition::whereNull('completed_at')->count() : 0,
            'meeting_notes_total' => Schema::hasTable('meeting_notes') ? MeetingNote::count() : 0,
            'sppd_total' => Schema::hasTable('sppds') ? Sppd::count() : 0,
            'guests_today' => Schema::hasTable('guests') ? Guest::whereDate('check_in_at', $todayDate)->count() : 0,
            'guests_month' => Schema::hasTable('guests') ? Guest::whereDate('check_in_at', '>=', $monthStart)->count() : 0,
        ];

        // 3. Sarana & Prasarana (Sarpras & Gudang)
        $sarprasStats = [
            'assets_total' => Schema::hasTable('assets') ? Asset::count() : 0,
            'assets_good' => Schema::hasTable('assets') ? Asset::where('condition', 'Baik')->count() : 0,
            'assets_damaged' => Schema::hasTable('assets') ? Asset::whereIn('condition', ['Rusak Ringan', 'Rusak Berat'])->count() : 0,
            'assets_value' => Schema::hasTable('assets') ? (float) Asset::sum('price') : 0.0,
            'rooms_total' => Schema::hasTable('rooms') ? Room::count() : 0,
            'maintenances_count' => Schema::hasTable('asset_maintenances') ? AssetMaintenance::count() : 0,
            'disposals_count' => Schema::hasTable('asset_disposals') ? AssetDisposal::count() : 0,
            'goods_total' => Schema::hasTable('goods') ? Good::count() : 0,
            'goods_low_stock' => Schema::hasTable('goods') ? Good::whereColumn('current_stock', '<=', 'minimum_stock')->count() : 0,
        ];

        // 4. Keuangan & RKAS / BKU
        $financeStats = [
            'budgets_count' => Schema::hasTable('budgets') ? Budget::count() : 0,
            'budgets_approved' => Schema::hasTable('budgets') ? Budget::where('is_approved', true)->count() : 0,
            'budgets_total_allocation' => Schema::hasTable('budgets') ? (float) Budget::sum('total_allocation') : 0.0,
            'cash_transactions_count' => Schema::hasTable('cash_transactions') ? CashTransaction::count() : 0,
            'cash_debit_total' => Schema::hasTable('cash_transactions') ? (float) CashTransaction::sum('debit') : 0.0,
            'cash_credit_total' => Schema::hasTable('cash_transactions') ? (float) CashTransaction::sum('credit') : 0.0,
            'cash_verified_count' => Schema::hasTable('cash_transactions') ? CashTransaction::where('is_verified', true)->count() : 0,
            'tax_records_count' => Schema::hasTable('tax_records') ? TaxRecord::count() : 0,
            'tax_total_amount' => Schema::hasTable('tax_records') ? (float) TaxRecord::sum('tax_amount') : 0.0,
        ];

        $recentLetters = Schema::hasTable('incoming_letters')
            ? IncomingLetter::orderByDesc('received_date')->orderByDesc('id')->take(8)->get()
            : collect();

        $recentGuests = Schema::hasTable('guests')
            ? Guest::orderByDesc('check_in_at')->orderByDesc('id')->take(8)->get()
            : collect();

        return view('pengawas.ketatausahaan', compact(
            'nowWib',
            'hrStats',
            'employmentBreakdown',
            'mailStats',
            'sarprasStats',
            'financeStats',
            'recentLetters',
            'recentGuests'
        ));
    }
}
