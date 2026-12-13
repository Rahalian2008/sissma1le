<?php

namespace App\Http\Controllers;

use App\Models\AcademicSupervision;
use App\Models\AcademicYear;
use App\Models\Achievement;
use App\Models\Asset;
use App\Models\Attendance;
use App\Models\AttendanceDevice;
use App\Models\AttendanceLocation;
use App\Models\AttendanceQrLog;
use App\Models\AttendanceRfidLog;
use App\Models\AttendanceSelfie;
use App\Models\AttendanceSession;
use App\Models\AuditLog;
use App\Models\BkCounselingSession;
use App\Models\Budget;
use App\Models\CashTransaction;
use App\Models\CbtExam;
use App\Models\ClassLearningAgenda;
use App\Models\Complaint;
use App\Models\CourseClass;
use App\Models\CurriculumTimetable;
use App\Models\CurriculumTimetableEntry;
use App\Models\Disposition;
use App\Models\EarlyLeaveRequest;
use App\Models\Election;
use App\Models\Employee;
use App\Models\EmployeeLeave;
use App\Models\Extracurricular;
use App\Models\ExtracurricularAttendance;
use App\Models\Guest;
use App\Models\GuidanceRecord;
use App\Models\Habit;
use App\Models\HabitDailyLog;
use App\Models\IncomingLetter;
use App\Models\KurnasCourseScore;
use App\Models\LessonPlan;
use App\Models\LibraryBook;
use App\Models\LibraryLoan;
use App\Models\LibraryMember;
use App\Models\LibraryVisitor;
use App\Models\LmsAssignment;
use App\Models\LmsAssignmentSubmission;
use App\Models\LmsCourseTeacherReflection;
use App\Models\LmsMaterial;
use App\Models\LmsQuiz;
use App\Models\Notification;
use App\Models\ParentGuardian;
use App\Models\PicketSchedule;
use App\Models\QuranTadarusLog;
use App\Models\QuranTahfidzRecord;
use App\Models\SchoolClass;
use App\Models\SchoolExitPermit;
use App\Models\SchoolHoliday;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\StudentScholarship;
use App\Models\Teacher;
use App\Models\TeachingJournal;
use App\Models\User;
use App\Models\Violation;
use App\Models\WorshipAttendance;
use App\Services\AttendanceService;
use App\Support\RolePermissionMatrix;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService
    ) {}

    /**
     * Main dashboard entrypoint: routes automatically by user role.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $this->attendanceService->ensureDailyAttendanceRecords();

        $user = Auth::user();

        // Resolve active role from session or database active_role
        $activeRole = session('active_role') ?? $user->active_role;
        $isSuperOrAdmin = $user->hasAnyRole(['super_admin', 'admin']);

        if ($activeRole && ($isSuperOrAdmin || $user->role === $activeRole || $user->hasRole($activeRole) || $activeRole === 'all_roles')) {
            if ($activeRole === 'all_roles') {
                $hasOperationalRoles = $user->hasAnyRole([
                    'guru', 'wali_kelas', 'bk', 'koordinator_bk', 'guru_bk',
                    'wakasek_kesiswaan', 'kesiswaan', 'wakasek_kurikulum', 'kurikulum',
                    'wakasek_humas', 'humas', 'wakasek_sarpras', 'sarpras',
                    'kepala_sekolah', 'kepala_laboratorium', 'koordinator_keagamaan',
                    'tu', 'staff', 'tenaga_administrasi', 'kepala_administrasi',
                    'ta_kesiswaan', 'ta_kepegawaian', 'ta_persuratan', 'ta_sarpras',
                    'bendahara_bosp', 'bendahara_bopd', 'bendahara_gaji', 'bendahara',
                    'operator', 'operator_dapodik',
                    'pembina_ekstra', 'guru_piket', 'tu_piket', 'petugas_piket',
                    'kepala_perpustakaan', 'pengelola_perpustakaan', 'pustakawan',
                    'adm_web', 'orang_tua', 'siswa',
                ]);

                if (! $hasOperationalRoles && $isSuperOrAdmin) {
                    return $this->adminDashboard();
                }

                return $this->combinedMultiRoleDashboard($request);
            }

            if ($activeRole === 'super_admin' || $activeRole === 'admin') {
                return $this->adminDashboard();
            }
            if ($activeRole === 'kepala_sekolah') {
                return $this->principalDashboard();
            }
            if ($activeRole === 'pengawas_pembina') {
                return $this->pengawasDashboard();
            }
            if ($activeRole === 'wakasek_kesiswaan' || $activeRole === 'kesiswaan') {
                return $this->studentAffairsDashboard();
            }
            if ($activeRole === 'wakasek_kurikulum') {
                return $this->curriculumDashboard();
            }
            if ($activeRole === 'wakasek_humas') {
                return $this->publicRelationsDashboard();
            }
            if ($activeRole === 'wakasek_sarpras' || $activeRole === 'kepala_laboratorium') {
                return $this->facilitiesDashboard();
            }
            if ($activeRole === 'wali_kelas') {
                return $this->homeroomDashboard();
            }
            if (in_array($activeRole, ['bk', 'koordinator_bk', 'guru_bk'], true)) {
                return $this->counselorDashboard();
            }
            if ($activeRole === 'pembina_ekstra') {
                return $this->teacherDashboard();
            }
            if ($activeRole === 'koordinator_keagamaan') {
                return redirect()->route('tahfidz.index');
            }
            if (in_array($activeRole, ['guru_piket', 'tu_piket', 'petugas_piket'], true)) {
                return redirect()->route('attendance.index');
            }
            if (in_array($activeRole, ['satpam', 'security'], true)) {
                return redirect()->route('attendance.kiosk-satpam');
            }
            if (in_array($activeRole, ['kepala_perpustakaan', 'pengelola_perpustakaan', 'pustakawan'], true)) {
                return redirect()->route('library.index');
            }
            if (in_array($activeRole, ['kepala_administrasi', 'ta_kesiswaan', 'ta_kepegawaian', 'ta_persuratan', 'ta_sarpras', 'bendahara_bosp', 'bendahara_bopd', 'bendahara_gaji', 'bendahara', 'tu', 'staff', 'tenaga_administrasi'], true)) {
                return redirect()->route('tu.dashboard');
            }
            if (in_array($activeRole, ['operator_dapodik', 'operator'], true)) {
                return $this->adminDashboard();
            }
            if ($activeRole === 'guru') {
                return $this->teacherDashboard();
            }
            if ($activeRole === 'orang_tua') {
                return $this->parentDashboard($request);
            }
            if ($activeRole === 'siswa' || $activeRole === 'sekretaris_kelas' || $activeRole === 'sekretaris_ekstra') {
                return $this->studentDashboard();
            }
        }

        // Multi-role prioritized dispatching based on primary role first
        $primary = $user->role;
        if ($primary === 'kepala_sekolah') {
            return $this->principalDashboard();
        }
        if ($primary === 'pengawas_pembina') {
            return $this->pengawasDashboard();
        }
        if ($primary === 'wakasek_kesiswaan' || $primary === 'kesiswaan') {
            return $this->studentAffairsDashboard();
        }
        if ($primary === 'wakasek_kurikulum') {
            return $this->curriculumDashboard();
        }
        if ($primary === 'wakasek_humas') {
            return $this->publicRelationsDashboard();
        }
        if ($primary === 'wakasek_sarpras' || $primary === 'kepala_laboratorium') {
            return $this->facilitiesDashboard();
        }
        if ($primary === 'wali_kelas') {
            return $this->homeroomDashboard();
        }
        if (in_array($primary, ['bk', 'koordinator_bk', 'guru_bk'], true)) {
            return $this->counselorDashboard();
        }
        if ($primary === 'guru') {
            return $this->teacherDashboard();
        }
        if ($primary === 'orang_tua') {
            return $this->parentDashboard($request);
        }
        if ($primary === 'siswa' || $primary === 'sekretaris_kelas' || $primary === 'sekretaris_ekstra') {
            return $this->studentDashboard();
        }
        if (in_array($primary, ['kepala_administrasi', 'ta_kesiswaan', 'ta_kepegawaian', 'ta_persuratan', 'ta_sarpras', 'bendahara_bosp', 'bendahara_bopd', 'bendahara_gaji', 'bendahara', 'tu', 'staff', 'tenaga_administrasi'], true)) {
            return redirect()->route('tu.dashboard');
        }
        if (in_array($primary, ['kepala_perpustakaan', 'pengelola_perpustakaan', 'pustakawan'], true)) {
            return redirect()->route('library.index');
        }
        if (in_array($primary, ['guru_piket', 'tu_piket', 'petugas_piket'], true)) {
            return redirect()->route('attendance.index');
        }
        if (in_array($primary, ['satpam', 'security'], true)) {
            return redirect()->route('attendance.kiosk-satpam');
        }
        if ($primary === 'pembina_ekstra') {
            return $this->teacherDashboard();
        }
        if ($primary === 'koordinator_keagamaan') {
            return redirect()->route('tahfidz.index');
        }

        // Multi-role prioritized dispatching
        if ($user->hasAnyRole(['super_admin', 'admin'])) {
            return $this->adminDashboard();
        }
        if ($user->hasRole('kepala_sekolah')) {
            return $this->principalDashboard();
        }
        if ($user->hasAnyRole(['wakasek_kesiswaan', 'kesiswaan'])) {
            return $this->studentAffairsDashboard();
        }
        if ($user->hasRole('wakasek_kurikulum')) {
            return $this->curriculumDashboard();
        }
        if ($user->hasRole('wakasek_humas')) {
            return $this->publicRelationsDashboard();
        }
        if ($user->hasRole('wakasek_sarpras') || $user->hasRole('kepala_laboratorium')) {
            return $this->facilitiesDashboard();
        }
        if ($user->hasRole('wali_kelas')) {
            return $this->homeroomDashboard();
        }
        if ($user->hasRole('bk') || $user->hasRole('koordinator_bk') || $user->hasRole('guru_bk')) {
            return $this->counselorDashboard();
        }
        if ($user->hasAnyRole(['kepala_administrasi', 'ta_kesiswaan', 'ta_kepegawaian', 'ta_persuratan', 'ta_sarpras', 'bendahara_bosp', 'bendahara_bopd', 'bendahara_gaji', 'bendahara', 'tu', 'staff', 'tenaga_administrasi'])) {
            return redirect()->route('tu.dashboard');
        }
        if ($user->hasAnyRole(['kepala_perpustakaan', 'pengelola_perpustakaan', 'pustakawan'])) {
            return redirect()->route('library.index');
        }
        if ($user->hasAnyRole(['guru_piket', 'tu_piket', 'petugas_piket'])) {
            return redirect()->route('attendance.index');
        }
        if ($user->hasRole('pembina_ekstra')) {
            return redirect()->route('extracurricular.index');
        }
        if ($user->hasRole('koordinator_keagamaan')) {
            return redirect()->route('tahfidz.index');
        }
        if ($user->hasRole('guru')) {
            return $this->teacherDashboard();
        }
        if ($user->hasRole('orang_tua')) {
            return $this->parentDashboard($request);
        }
        if ($user->hasRole('siswa') || $user->hasRole('sekretaris_kelas') || $user->hasRole('sekretaris_ekstra')) {
            return $this->studentDashboard();
        }
        if ($user->canManageLibrary()) {
            return redirect()->route('library.index');
        }
        if ($user->isTenagaAdministrasi()) {
            return redirect()->route('tu.dashboard');
        }

        return redirect()->route('login');
    }

    /**
     * Dashboard Siswa
     */
    public function studentDashboard(): View
    {
        $user = Auth::user();
        $student = $user->student()->first() ?? Student::where('user_id', $user->id)->first() ?? Student::first();
        $today = Carbon::today()->toDateString();

        // Status presensi hari ini
        $todayAttendance = Attendance::where('student_id', $student->id)
            ->where('date', $today)
            ->first();

        // Persentase kehadiran
        $attendanceRate = $student->attendancePercentage();

        // Total poin prestasi & pelanggaran (DIPISAH TEGAS!)
        $totalAchievementPoints = $student->totalAchievementPoints();
        $totalViolationPoints = $student->totalViolationPoints();

        // Status tata tertib
        $rewardStatus = $student->reward_status;
        $guidanceStatus = $student->guidance_status;

        // Progress 7 Kebiasaan Hari Ini
        $habits = Habit::orderBy('order_number')->get();
        $todayHabitLogs = HabitDailyLog::where('student_id', $student->id)
            ->where('date', $today)
            ->get()
            ->keyBy('habit_id');

        $completedHabitsCount = $todayHabitLogs->where('is_completed', true)->count();
        $habitProgressPercentage = count($habits) > 0 ? round(($completedHabitsCount / count($habits)) * 100) : 0;

        // Notifikasi terbaru
        $notifications = Notification::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        // Riwayat presensi 7 hari terakhir
        $recentAttendances = Attendance::where('student_id', $student->id)
            ->orderByDesc('date')
            ->take(7)
            ->get();

        // Papan Peringkat Prestasi Keseluruhan Siswa (Top Achievers Sekolah)
        $allAchievers = Student::with(['schoolClass', 'achievements' => fn ($q) => $q->where('status', 'DIVERIFIKASI')])
            ->where('is_active', true)
            ->get()
            ->map(function ($st) {
                $points = (int) $st->achievements->sum('points');

                return [
                    'student' => $st,
                    'points' => $points,
                    'count' => $st->achievements->count(),
                    'reward_status' => $st->reward_status,
                ];
            })
            ->sortByDesc('points')
            ->values();

        $studentRank = $allAchievers->search(fn ($item) => $item['student']->id === $student->id);
        $studentRank = $studentRank !== false ? ($studentRank + 1) : null;
        $topAchievers = $allAchievers->take(10);
        $worshipTahfidzSummary = $this->getWorshipTahfidzDashboardData(null, $student->id);

        $studentExtracurriculars = collect();
        $todayExtraAttendances = collect();

        if ($student) {
            $studentExtracurriculars = $student->extracurriculars()
                ->where('is_active', true)
                ->with(['teacher.user', 'teachers.user'])
                ->get()
                ->sortByDesc(fn ($ex) => in_array($ex->pivot->role ?? '', ['Sekretaris', 'sekretaris_ekstra', 'Sekretaris Ekstrakurikuler'], true) ? 1 : 0)
                ->values();

            if ($studentExtracurriculars->isNotEmpty()) {
                $todayExtraAttendances = ExtracurricularAttendance::where('student_id', $student->id)
                    ->whereDate('date', $today)
                    ->get()
                    ->keyBy('extracurricular_id');
            }
        }

        $schedule = AttendanceService::getScheduleForDay(Carbon::now('Asia/Jakarta'));
        $lmsLibraryData = $this->getLmsLibraryDashboardData($user);
        $featureSummary = $this->getSisma1leFeatureSummary($user, $student?->class_id, $student);

        $dayMap = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            0 => 'Minggu',
        ];
        $todayIndonesianDay = $dayMap[Carbon::now('Asia/Jakarta')->dayOfWeek] ?? 'Senin';
        $activeCurriculumTimetable = Schema::hasTable('curriculum_timetables')
            ? CurriculumTimetable::activePublished()
            : null;
        $todayCurriculumPeriods = $activeCurriculumTimetable
            ? $activeCurriculumTimetable->periods()
                ->where('day', $todayIndonesianDay)
                ->orderBy('sort_order')
                ->get()
            : collect();
        $todayCurriculumEntries = ($activeCurriculumTimetable && $student?->class_id)
            ? CurriculumTimetableEntry::query()
                ->where('timetable_id', $activeCurriculumTimetable->id)
                ->where('school_class_id', $student->class_id)
                ->where('day', $todayIndonesianDay)
                ->with(['subject:id,name,code', 'teacher:id,name', 'period:id,period_number,label,start_time,end_time,slot_type'])
                ->orderBy('period_number')
                ->get()
            : collect();

        return view('dashboards.student', compact(
            'student',
            'todayAttendance',
            'attendanceRate',
            'totalAchievementPoints',
            'totalViolationPoints',
            'rewardStatus',
            'guidanceStatus',
            'habits',
            'todayHabitLogs',
            'completedHabitsCount',
            'habitProgressPercentage',
            'notifications',
            'recentAttendances',
            'topAchievers',
            'studentRank',
            'worshipTahfidzSummary',
            'studentExtracurriculars',
            'todayExtraAttendances',
            'schedule',
            'lmsLibraryData',
            'featureSummary',
            'activeCurriculumTimetable',
            'todayIndonesianDay',
            'todayCurriculumPeriods',
            'todayCurriculumEntries'
        ));
    }

    /**
     * Dashboard Gabungan Multi-Peran (Mode Semua Akses)
     * Menggabungkan tanggung jawab dan layar pantau peran-peran aktif pengguna (Guru Mapel, Wali Kelas, Wakasek, BK, dll.)
     */
    public function combinedMultiRoleDashboard(Request $request): View
    {
        $user = Auth::user();
        $teacher = $user->teacher;
        $today = Carbon::today('Asia/Jakarta')->toDateString();

        $allUserRoles = $user->all_roles;
        if (empty($allUserRoles)) {
            $allUserRoles = [$user->role];
        }

        $activeRoleNames = array_map(fn ($r) => RolePermissionMatrix::getRoleTitle((string) $r, $user), $allUserRoles);

        // Guru Mapel data
        $activeSessions = collect();
        $todayPresentCount = 0;
        $pendingAchievements = 0;
        $pendingViolations = 0;
        if ($user->hasAnyRole(['guru', 'wakasek_kurikulum', 'kurikulum', 'kepala_sekolah'])) {
            $activeSessions = AttendanceSession::with('schoolClass')
                ->whereDate('date', $today)
                ->orderByDesc('start_time')
                ->get();
            $todayPresentCount = Attendance::whereDate('date', $today)
                ->whereIn('status', ['HADIR', 'TERLAMBAT'])
                ->count();
            $pendingAchievements = Achievement::where('status', 'MENUNGGU_VERIFIKASI')->count();
            $pendingViolations = Violation::where('status', 'MENUNGGU_VERIFIKASI')->count();
        }

        // Wali Kelas data
        $class = null;
        $students = collect();
        $totalStudents = 0;
        $presentToday = 0;
        $lateToday = 0;
        $permissionToday = 0;
        $sickToday = 0;
        $alphaToday = 0;
        $absentToday = 0;
        $needGuidanceStudents = collect();
        $analytics = [];

        if ($user->hasRole('wali_kelas') || $user->role === 'wali_kelas') {
            $class = $teacher?->homeroomClass ?? SchoolClass::where('homeroom_teacher_id', $teacher?->id)->first();
            if ($class) {
                $students = $class->students()->with([
                    'schoolClass',
                    'attendances' => fn ($q) => $q->where('date', $today),
                    'worshipAttendances' => fn ($q) => $q->where('date', $today),
                    'extracurricularAttendances' => fn ($q) => $q->where('date', $today)->with('extracurricular'),
                    'tahfidzRecords',
                    'achievements',
                    'violations',
                ])->get();

                foreach ($students as $s) {
                    $att = $s->attendances->first();
                    if ($att) {
                        if ($att->status === 'HADIR') {
                            $presentToday++;
                        } elseif ($att->status === 'TERLAMBAT') {
                            $lateToday++;
                        } elseif ($att->status === 'IZIN') {
                            $permissionToday++;
                        } elseif ($att->status === 'SAKIT') {
                            $sickToday++;
                        } else {
                            $alphaToday++;
                        }
                    } else {
                        $alphaToday++;
                    }
                }

                $totalStudents = $students->count();
                $absentToday = $permissionToday + $sickToday + $alphaToday;
                $needGuidanceStudents = $students->filter(fn ($s) => $s->totalViolationPoints() >= 75);
                $analytics = $this->getDashboardAnalytics($class->id);
            }
        }

        // BK Data
        $bkCasesCount = 0;
        if ($user->hasAnyRole(['bk', 'koordinator_bk', 'guru_bk'])) {
            if (Schema::hasTable('bk_counseling_sessions')) {
                $bkCasesCount = BkCounselingSession::count();
            }
        }

        // Wakasek Kesiswaan Data
        $totalEarlyLeavesToday = 0;
        $totalSchoolPassesToday = 0;
        if ($user->hasAnyRole(['wakasek_kesiswaan', 'kesiswaan', 'guru_piket', 'tu_piket', 'petugas_piket'])) {
            if (Schema::hasTable('early_leave_requests')) {
                $totalEarlyLeavesToday = EarlyLeaveRequest::whereDate('date', $today)->count();
            }
            if (Schema::hasTable('school_exit_permits')) {
                $totalSchoolPassesToday = SchoolExitPermit::whereDate('date', $today)->count();
            }
        }

        // Role-group capability flags for Combined Multi-Role Dashboard
        $multiRoleFlags = [
            'is_kepsek_or_admin' => $user->hasAnyRole(['kepala_sekolah', 'super_admin', 'admin']),
            'is_kurikulum' => $user->hasAnyRole(['wakasek_kurikulum', 'kurikulum']),
            'is_kesiswaan' => $user->hasAnyRole(['wakasek_kesiswaan', 'kesiswaan']),
            'is_humas' => $user->hasAnyRole(['wakasek_humas', 'humas']),
            'is_sarpras' => $user->hasAnyRole(['wakasek_sarpras', 'sarpras', 'kepala_laboratorium']),
            'is_bk' => $user->hasAnyRole(['bk', 'koordinator_bk', 'guru_bk']),
            'is_library' => $user->hasAnyRole(['kepala_perpustakaan', 'pengelola_perpustakaan', 'pustakawan']),
            'is_keagamaan' => $user->hasRole('koordinator_keagamaan'),
            'is_ekstra' => $user->hasRole('pembina_ekstra'),
            'is_piket' => $user->hasAnyRole(['guru_piket', 'tu_piket', 'petugas_piket']),
            'is_tu' => $user->canAccessTuModule(),
            'is_adm_web' => $user->canAccessInActiveRole('website_content'),
        ];

        $teacherExtracurriculars = collect();
        if ($multiRoleFlags['is_ekstra'] && $teacher && Schema::hasTable('extracurriculars')) {
            $teacherExtracurriculars = Extracurricular::where('is_active', true)
                ->where(function ($q) use ($teacher) {
                    $q->where('teacher_id', $teacher->id)
                        ->orWhereHas('teachers', fn ($tq) => $tq->where('teachers.id', $teacher->id));
                })
                ->get();
        }

        $sarprasSummary = [
            'devices_total' => 0,
            'devices_active' => 0,
            'scans_today' => 0,
        ];
        if ($multiRoleFlags['is_sarpras'] && Schema::hasTable('attendance_devices')) {
            $sarprasSummary['devices_total'] = AttendanceDevice::count();
            $sarprasSummary['devices_active'] = AttendanceDevice::where('is_active', true)->count();
            $sarprasSummary['scans_today'] = AttendanceRfidLog::whereDate('scanned_at', $today)->count()
                + AttendanceQrLog::whereDate('scanned_at', $today)->count()
                + AttendanceSelfie::whereDate('created_at', $today)->count();
        }

        $worshipTahfidzSummary = $this->getWorshipTahfidzDashboardData($class?->id ?? null, null);
        $lmsLibraryData = $this->getLmsLibraryDashboardData($user);
        $schoolAgendasData = $this->getTodayAgendasAndActivitiesData();
        $featureSummary = $this->getSisma1leFeatureSummary($user, $class?->id);

        return view('dashboards.combined_multi_role', array_merge(compact(
            'user',
            'teacher',
            'today',
            'allUserRoles',
            'activeRoleNames',
            'activeSessions',
            'todayPresentCount',
            'pendingAchievements',
            'pendingViolations',
            'class',
            'students',
            'totalStudents',
            'presentToday',
            'lateToday',
            'permissionToday',
            'sickToday',
            'alphaToday',
            'absentToday',
            'needGuidanceStudents',
            'bkCasesCount',
            'totalEarlyLeavesToday',
            'totalSchoolPassesToday',
            'multiRoleFlags',
            'teacherExtracurriculars',
            'sarprasSummary',
            'worshipTahfidzSummary',
            'lmsLibraryData',
            'schoolAgendasData',
            'featureSummary'
        ), $analytics));
    }

    /**
     * Dashboard Guru
     */
    public function teacherDashboard(): View
    {
        $user = Auth::user();
        $teacher = $user->teacher;
        $today = Carbon::today('Asia/Jakarta')->toDateString();

        // Sesi presensi aktif hari ini oleh guru ini
        $activeSessions = AttendanceSession::with('schoolClass')
            ->whereDate('date', $today)
            ->orderByDesc('start_time')
            ->get();

        // Statistik input prestasi & pelanggaran
        $pendingAchievements = Achievement::where('status', 'MENUNGGU_VERIFIKASI')->count();
        $pendingViolations = Violation::where('status', 'MENUNGGU_VERIFIKASI')->count();

        // Siswa yang hadir hari ini
        $todayPresentCount = Attendance::where('date', $today)
            ->whereIn('status', ['HADIR', 'TERLAMBAT'])
            ->count();

        $worshipTahfidzSummary = $this->getWorshipTahfidzDashboardData(null, null);
        $lmsLibraryData = $this->getLmsLibraryDashboardData($user);
        $schoolAgendasData = $this->getTodayAgendasAndActivitiesData();
        $featureSummary = $this->getSisma1leFeatureSummary($user);

        return view('dashboards.teacher', compact(
            'teacher',
            'activeSessions',
            'pendingAchievements',
            'pendingViolations',
            'todayPresentCount',
            'worshipTahfidzSummary',
            'lmsLibraryData',
            'schoolAgendasData',
            'featureSummary'
        ));
    }

    /**
     * Dashboard Wali Kelas
     */
    /**
     * Dashboard Wali Kelas
     */
    public function homeroomDashboard(): View
    {
        $user = Auth::user();
        $teacher = $user->teacher;
        $class = $teacher?->homeroomClass;
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $classId = $class?->id ?? -1;

        $students = $class ? $class->students()->with([
            'schoolClass',
            'attendances' => fn ($q) => $q->where('date', $today),
            'worshipAttendances' => fn ($q) => $q->where('date', $today),
            'extracurricularAttendances' => fn ($q) => $q->where('date', $today)->with('extracurricular'),
            'tahfidzRecords',
            'achievements',
            'violations',
        ])->get() : collect();

        $presentToday = 0;
        $lateToday = 0;
        $permissionToday = 0;
        $sickToday = 0;
        $alphaToday = 0;

        foreach ($students as $s) {
            $att = $s->attendances->first();
            if ($att) {
                if ($att->status === 'HADIR') {
                    $presentToday++;
                } elseif ($att->status === 'TERLAMBAT') {
                    $lateToday++;
                } elseif ($att->status === 'IZIN') {
                    $permissionToday++;
                } elseif ($att->status === 'SAKIT') {
                    $sickToday++;
                } else {
                    $alphaToday++;
                }
            } else {
                $alphaToday++;
            }
        }

        $totalStudents = $students->count();
        $absentToday = $permissionToday + $sickToday + $alphaToday;

        // Siswa yang perlu perhatian (Poin pelanggaran >= 75)
        $needGuidanceStudents = $students->filter(fn ($s) => $s->totalViolationPoints() >= 75);

        $analytics = $this->getDashboardAnalytics($class ? $class->id : -1);
        $worshipTahfidzSummary = $this->getWorshipTahfidzDashboardData($class?->id, null);
        $lmsLibraryData = $this->getLmsLibraryDashboardData($user);
        $schoolAgendasData = $this->getTodayAgendasAndActivitiesData();
        $featureSummary = $this->getSisma1leFeatureSummary($user, $class?->id);

        return view('dashboards.homeroom', array_merge(compact(
            'today',
            'teacher',
            'class',
            'students',
            'totalStudents',
            'presentToday',
            'lateToday',
            'permissionToday',
            'sickToday',
            'alphaToday',
            'absentToday',
            'needGuidanceStudents',
            'worshipTahfidzSummary',
            'lmsLibraryData',
            'schoolAgendasData',
            'featureSummary'
        ), $analytics));
    }

    /**
     * Dashboard BK (Bimbingan Konseling)
     */
    public function counselorDashboard(): View
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $totalStudents = Student::where('is_active', true)->count();

        // 1. Presensi Utama
        $todayAttendances = Attendance::whereDate('date', $today)->get();
        $hadirCount = $todayAttendances->where('status', 'HADIR')->count();
        $terlambatCount = $todayAttendances->where('status', 'TERLAMBAT')->count();
        $izinCount = $todayAttendances->where('status', 'IZIN')->count();
        $sakitCount = $todayAttendances->where('status', 'SAKIT')->count();
        $alpaCount = max(0, $totalStudents - ($hadirCount + $terlambatCount + $izinCount + $sakitCount));

        $attendanceStats = [
            'total_students' => $totalStudents,
            'hadir' => $hadirCount,
            'terlambat' => $terlambatCount,
            'izin' => $izinCount,
            'sakit' => $sakitCount,
            'alpa' => $alpaCount,
            'hadir_pct' => $totalStudents > 0 ? round((($hadirCount + $terlambatCount) / $totalStudents) * 100, 1) : 0,
            'izin_pct' => $totalStudents > 0 ? round(($izinCount / $totalStudents) * 100, 1) : 0,
            'sakit_pct' => $totalStudents > 0 ? round(($sakitCount / $totalStudents) * 100, 1) : 0,
            'alpa_pct' => $totalStudents > 0 ? round(($alpaCount / $totalStudents) * 100, 1) : 0,
        ];

        // Deteksi Dini BK: Siswa dengan Alpa Berulang (>= 3 Alpa)
        $chronicAlpaStudents = Student::with('schoolClass')
            ->where('is_active', true)
            ->whereHas('attendances', function ($q) {
                $q->where('status', 'ALPA');
            }, '>=', 3)
            ->withCount(['attendances as total_alpa' => function ($q) {
                $q->where('status', 'ALPA');
            }])
            ->orderByDesc('total_alpa')
            ->take(8)
            ->get();

        // Deteksi Dini BK: Siswa Sering Terlambat (>= 3 Kali)
        $chronicLateStudents = Student::with('schoolClass')
            ->where('is_active', true)
            ->whereHas('attendances', function ($q) {
                $q->where('status', 'TERLAMBAT');
            }, '>=', 3)
            ->withCount(['attendances as total_terlambat' => function ($q) {
                $q->where('status', 'TERLAMBAT');
            }])
            ->orderByDesc('total_terlambat')
            ->take(8)
            ->get();

        // 2. Tata Tertib & Kasus Konseling
        $allStudents = Student::with(['schoolClass', 'violations', 'guidanceRecords'])->get();

        // Filter siswa yang mencapai ambang pembinaan: 75-124 (Wali Kelas), 125-175 (SP1), 176-199 (SP2), 200 (SP3), >200 (Rapat)
        $studentsNeedingAction = $allStudents->filter(fn ($s) => $s->totalViolationPoints() >= 75)
            ->sortByDesc(fn ($s) => $s->totalViolationPoints());

        $totalVerifiedAchievements = Achievement::where('status', 'DIVERIFIKASI')->count();
        $totalAchievementPoints = (int) Achievement::where('status', 'DIVERIFIKASI')->sum('points');
        $totalVerifiedViolations = Violation::where('status', 'DIVERIFIKASI')->count();
        $totalViolationPoints = (int) Violation::where('status', 'DIVERIFIKASI')->sum('points');

        $activeGuidanceCases = GuidanceRecord::with(['student.schoolClass', 'counselor'])
            ->where('status', 'DALAM_PROSES')
            ->orderByDesc('date')
            ->get();

        $recentViolations = Violation::with(['student.schoolClass', 'category'])
            ->orderByDesc('date')
            ->take(10)
            ->get();

        // 3. Karakter 7 Kebiasaan Anak Indonesia Hebat (7 KAIH)
        $habits = Habit::orderBy('order_number')->get();
        $todayHabitLogs = HabitDailyLog::where('date', $today)->get();
        $completedHabitsCount = $todayHabitLogs->where('is_completed', true)->count();
        $totalExpectedHabits = max(1, $totalStudents * count($habits));
        $habitCompletionRate = round(($completedHabitsCount / $totalExpectedHabits) * 100, 1);

        // 4. Peribadatan (Dzuhur, Dhuha, Keputrian), Ekstrakurikuler, dan Tahfidz Juz 30
        $worshipTahfidzSummary = $this->getWorshipTahfidzDashboardData(null, null);

        $analytics = $this->getDashboardAnalytics(null);
        $schoolAgendasData = $this->getTodayAgendasAndActivitiesData();
        $featureSummary = $this->getSisma1leFeatureSummary(Auth::user());

        return view('dashboards.counselor', array_merge(compact(
            'totalStudents',
            'attendanceStats',
            'chronicAlpaStudents',
            'chronicLateStudents',
            'studentsNeedingAction',
            'totalVerifiedAchievements',
            'totalAchievementPoints',
            'totalVerifiedViolations',
            'totalViolationPoints',
            'activeGuidanceCases',
            'recentViolations',
            'habits',
            'completedHabitsCount',
            'habitCompletionRate',
            'worshipTahfidzSummary',
            'schoolAgendasData',
            'featureSummary'
        ), $analytics));
    }

    /**
     * Dashboard Kepala Sekolah (Monitoring & Pengawasan Eksekutif Terpadu SIS-SMA1LE)
     */
    public function principalDashboard(): View
    {
        $core = $this->buildPrincipalCoreMetrics();
        $today = Carbon::today('Asia/Jakarta');
        $todayDate = $today->toDateString();
        $monthStart = $today->copy()->startOfMonth()->toDateString();

        $tadarusStats = [
            'today_sessions' => 0,
            'today_ayahs' => 0,
            'month_sessions' => 0,
            'month_ayahs' => 0,
            'flagged_count' => 0,
            'group_counts' => [],
        ];
        if (Schema::hasTable('quran_tadarus_logs')) {
            $validStatuses = QuranTadarusLog::countedStatuses();
            $groupLabels = QuranTadarusLog::participantGroupLabels();
            $groupCounts = [];
            foreach ($groupLabels as $groupKey => $groupLabel) {
                $groupCounts[] = [
                    'key' => $groupKey,
                    'label' => $groupLabel,
                    'sessions' => QuranTadarusLog::where('participant_group', $groupKey)
                        ->whereDate('reading_date', '>=', $monthStart)
                        ->whereDate('reading_date', '<=', $todayDate)
                        ->whereIn('verification_status', $validStatuses)
                        ->count(),
                    'ayahs' => (int) QuranTadarusLog::where('participant_group', $groupKey)
                        ->whereDate('reading_date', '>=', $monthStart)
                        ->whereDate('reading_date', '<=', $todayDate)
                        ->whereIn('verification_status', $validStatuses)
                        ->sum('total_ayahs'),
                ];
            }

            $tadarusStats = [
                'today_sessions' => QuranTadarusLog::whereDate('reading_date', $todayDate)->whereIn('verification_status', $validStatuses)->count(),
                'today_ayahs' => (int) QuranTadarusLog::whereDate('reading_date', $todayDate)->whereIn('verification_status', $validStatuses)->sum('total_ayahs'),
                'month_sessions' => QuranTadarusLog::whereDate('reading_date', '>=', $monthStart)->whereDate('reading_date', '<=', $todayDate)->whereIn('verification_status', $validStatuses)->count(),
                'month_ayahs' => (int) QuranTadarusLog::whereDate('reading_date', '>=', $monthStart)->whereDate('reading_date', '<=', $todayDate)->whereIn('verification_status', $validStatuses)->sum('total_ayahs'),
                'flagged_count' => QuranTadarusLog::whereIn('verification_status', [QuranTadarusLog::STATUS_FLAGGED, QuranTadarusLog::STATUS_PENDING_MANUAL])->count(),
                'group_counts' => $groupCounts,
            ];
        }

        $hasJournalLat = Schema::hasTable('teaching_journals') && Schema::hasColumn('teaching_journals', 'latitude');
        $hasReflectionsTable = Schema::hasTable('lms_course_teacher_reflections');
        $reflectionsAvg = 0.0;
        $reflectionsCount = 0;
        if ($hasReflectionsTable) {
            $allReflections = LmsCourseTeacherReflection::all(['clarity_rating', 'interaction_rating', 'mastery_rating', 'feedback_rating']);
            $reflectionsCount = $allReflections->count();
            if ($reflectionsCount > 0) {
                $reflectionsAvg = round((float) $allReflections->avg(fn ($r) => $r->averageRating()), 1);
            }
        }

        $curriculumExecutiveStats = [
            'total_courses' => Schema::hasTable('course_classes') ? CourseClass::where('is_active', true)->count() : 0,
            'journals_month' => Schema::hasTable('teaching_journals')
                ? TeachingJournal::whereDate('date', '>=', $monthStart)->whereDate('date', '<=', $todayDate)->count()
                : 0,
            'journals_verified' => Schema::hasTable('teaching_journals')
                ? TeachingJournal::whereDate('date', '>=', $monthStart)->whereDate('date', '<=', $todayDate)->where('is_verified_by_kurikulum', true)->count()
                : 0,
            'journals_gps' => $hasJournalLat
                ? TeachingJournal::whereDate('date', '>=', $monthStart)->whereNotNull('latitude')->count()
                : 0,
            'cbt_total' => Schema::hasTable('cbt_exams') ? CbtExam::count() : 0,
            'cbt_active' => Schema::hasTable('cbt_exams') ? CbtExam::whereIn('status', ['published', 'active'])->count() : 0,
            'lesson_plans_approved' => Schema::hasTable('lesson_plans') ? LessonPlan::where('status', 'APPROVED')->count() : 0,
            'supervisions_count' => Schema::hasTable('academic_supervisions') ? AcademicSupervision::count() : 0,
            'supervisions_avg' => Schema::hasTable('academic_supervisions')
                ? round((float) (AcademicSupervision::whereNotNull('final_score')->avg('final_score') ?? 0), 1)
                : 0.0,
            'reflections_count' => $reflectionsCount,
            'reflections_avg' => $reflectionsAvg,
            'rapor_scores_count' => Schema::hasTable('kurnas_course_scores') ? KurnasCourseScore::count() : 0,
        ];

        $teachersActive = Teacher::where('is_active', true)
            ->where(fn ($q) => $q->where('employment_type', 'Guru')->orWhereNull('employment_type'))
            ->count();
        $tendikActive = Schema::hasTable('employees')
            ? Employee::where('is_active', true)->where('employment_type', 'Tenaga Kependidikan')->count()
            : 0;
        if ($tendikActive === 0) {
            $tendikActive = Teacher::where('is_active', true)->where('employment_type', 'Tenaga Kependidikan')->count();
        }

        $tuExecutiveStats = [
            'teachers_active' => $teachersActive,
            'tendik_active' => $tendikActive,
            'leaves_pending' => Schema::hasTable('employee_leaves') ? EmployeeLeave::where('status', 'pending')->count() : 0,
            'incoming_month' => Schema::hasTable('incoming_letters') ? IncomingLetter::whereDate('received_date', '>=', $monthStart)->count() : 0,
            'dispositions_pending' => Schema::hasTable('dispositions') ? Disposition::whereNull('completed_at')->count() : 0,
            'guests_today' => Schema::hasTable('guests') ? Guest::whereDate('check_in_at', $todayDate)->count() : 0,
            'assets_total' => Schema::hasTable('assets') ? Asset::count() : 0,
            'assets_good' => Schema::hasTable('assets') ? Asset::where('condition', 'Baik')->count() : 0,
            'budgets_approved' => Schema::hasTable('budgets') ? Budget::where('is_approved', true)->count() : 0,
            'cash_verified' => Schema::hasTable('cash_transactions') ? CashTransaction::where('is_verified', true)->count() : 0,
        ];

        $bkElectionStats = [
            'counseling_month' => Schema::hasTable('bk_counseling_sessions')
                ? BkCounselingSession::whereDate('date', '>=', $monthStart)->whereDate('date', '<=', $todayDate)->count()
                : 0,
            'active_elections' => Schema::hasTable('elections') ? Election::where('status', Election::STATUS_ACTIVE)->count() : 0,
            'total_elections' => Schema::hasTable('elections') ? Election::count() : 0,
        ];

        return view('dashboards.principal', array_merge($core, compact(
            'tadarusStats',
            'curriculumExecutiveStats',
            'tuExecutiveStats',
            'bkElectionStats'
        )));
    }

    /**
     * Dashboard Pengawas Pembina (Pendamping Satuan Pendidikan — Monitoring & Laporan Read-Only)
     */
    public function pengawasDashboard(): View
    {
        $core = $this->buildPrincipalCoreMetrics();
        $today = Carbon::today('Asia/Jakarta');
        $todayDate = $today->toDateString();
        $monthStart = $today->copy()->startOfMonth()->toDateString();

        $totalClasses = SchoolClass::count();
        $activeAcademicYear = AcademicYear::where('is_active', true)->first();
        $headmaster = Teacher::getHeadmaster();
        $schoolSettings = SchoolSetting::allAsAssoc();

        $totalTeachers = Teacher::where('is_active', true)
            ->where(function ($q) {
                $q->where('employment_type', 'Guru')->orWhereNull('employment_type');
            })
            ->count();

        $totalTendik = Teacher::where('is_active', true)
            ->where('employment_type', 'Tenaga Kependidikan')
            ->count();
        if ($totalTendik === 0 && Schema::hasTable('employees')) {
            $totalTendik = Employee::where('is_active', true)
                ->where('employment_type', 'Tenaga Kependidikan')
                ->count();
        }

        $curriculumStats = [
            'lesson_plans' => Schema::hasTable('lesson_plans') ? LessonPlan::count() : 0,
            'journals_month' => Schema::hasTable('teaching_journals')
                ? TeachingJournal::whereDate('date', '>=', $monthStart)->whereDate('date', '<=', $todayDate)->count()
                : 0,
            'journals_verified' => Schema::hasTable('teaching_journals')
                ? TeachingJournal::whereDate('date', '>=', $monthStart)->whereDate('date', '<=', $todayDate)->where('is_verified_by_kurikulum', true)->count()
                : 0,
            'cbt_total' => Schema::hasTable('cbt_exams') ? CbtExam::count() : 0,
            'cbt_active' => Schema::hasTable('cbt_exams') ? CbtExam::whereIn('status', ['published', 'active'])->count() : 0,
            'supervisions_count' => Schema::hasTable('academic_supervisions') ? AcademicSupervision::count() : 0,
            'supervisions_avg' => Schema::hasTable('academic_supervisions')
                ? round((float) (AcademicSupervision::whereNotNull('final_score')->avg('final_score') ?? 0), 1)
                : 0.0,
        ];

        $tadarusStats = [
            'today_sessions' => 0,
            'today_ayahs' => 0,
            'month_sessions' => 0,
            'month_ayahs' => 0,
            'flagged_count' => 0,
        ];
        if (Schema::hasTable('quran_tadarus_logs')) {
            $validStatuses = QuranTadarusLog::countedStatuses();
            $tadarusStats = [
                'today_sessions' => QuranTadarusLog::whereDate('reading_date', $todayDate)->whereIn('verification_status', $validStatuses)->count(),
                'today_ayahs' => (int) QuranTadarusLog::whereDate('reading_date', $todayDate)->whereIn('verification_status', $validStatuses)->sum('total_ayahs'),
                'month_sessions' => QuranTadarusLog::whereDate('reading_date', '>=', $monthStart)->whereDate('reading_date', '<=', $todayDate)->whereIn('verification_status', $validStatuses)->count(),
                'month_ayahs' => (int) QuranTadarusLog::whereDate('reading_date', '>=', $monthStart)->whereDate('reading_date', '<=', $todayDate)->whereIn('verification_status', $validStatuses)->sum('total_ayahs'),
                'flagged_count' => QuranTadarusLog::whereIn('verification_status', [QuranTadarusLog::STATUS_FLAGGED, QuranTadarusLog::STATUS_PENDING_MANUAL])->count(),
            ];
        }

        $monthlyLibraryVisitors = Schema::hasTable('library_visitors')
            ? LibraryVisitor::whereBetween('visited_at', [$today->copy()->startOfMonth()->startOfDay(), $today->copy()->endOfDay()])->count()
            : 0;

        $extracurricularCount = Schema::hasTable('extracurriculars')
            ? Extracurricular::where('is_active', true)->count()
            : 0;

        $electionStats = [
            'total' => 0,
            'active' => 0,
            'closed' => 0,
            'latest' => null,
        ];
        if (Schema::hasTable('elections')) {
            $electionStats = [
                'total' => Election::count(),
                'active' => Election::where('status', Election::STATUS_ACTIVE)->count(),
                'closed' => Election::where('status', Election::STATUS_CLOSED)->count(),
                'latest' => Election::withCount(['candidates', 'participations'])->latest('id')->first(),
            ];
        }

        $bkStats = [
            'counseling_month' => Schema::hasTable('bk_counseling_sessions')
                ? BkCounselingSession::whereDate('date', '>=', $monthStart)->whereDate('date', '<=', $todayDate)->count()
                : 0,
            'active_guidance' => Schema::hasTable('guidance_records')
                ? GuidanceRecord::where('status', 'DALAM_PROSES')->count()
                : 0,
        ];

        $supervisionSnapshot = [
            'total_classes' => $totalClasses,
            'total_teachers' => $totalTeachers,
            'total_tendik' => $totalTendik,
            'active_academic_year' => $activeAcademicYear?->name ?? ($schoolSettings['academic_year'] ?? date('Y').'/'.(date('Y') + 1)),
            'headmaster_name' => $headmaster['name'] ?? ($schoolSettings['headmaster_name'] ?? 'Kepala SMAN 1 Lengkong'),
            'headmaster_nip' => $headmaster['nip'] ?? ($schoolSettings['headmaster_nip'] ?? '-'),
            'school_name' => $schoolSettings['school_name'] ?? 'SMA Negeri 1 Lengkong',
            'npsn' => $schoolSettings['npsn'] ?? '20202274',
            'monthly_library_visitors' => $monthlyLibraryVisitors,
            'extracurricular_count' => $extracurricularCount,
        ];

        return view('dashboards.pengawas_pembina', array_merge($core, compact(
            'curriculumStats',
            'tadarusStats',
            'electionStats',
            'bkStats',
            'supervisionSnapshot'
        )));
    }

    /**
     * Agregasi KPI inti sekolah untuk Dashboard Kepala Sekolah dan Dashboard Pengawas Pembina.
     *
     * @return array<string, mixed>
     */
    protected function buildPrincipalCoreMetrics(): array
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $totalStudents = Student::where('is_active', true)->count();
        $todayAttendances = Attendance::whereDate('date', $today)->get();

        $hadirCount = $todayAttendances->where('status', 'HADIR')->count();
        $terlambatCount = $todayAttendances->where('status', 'TERLAMBAT')->count();
        $izinCount = $todayAttendances->where('status', 'IZIN')->count();
        $sakitCount = $todayAttendances->where('status', 'SAKIT')->count();
        $alpaCount = max(0, $totalStudents - ($hadirCount + $terlambatCount + $izinCount + $sakitCount));

        $attendanceStats = [
            'total_students' => $totalStudents,
            'hadir' => $hadirCount,
            'terlambat' => $terlambatCount,
            'izin' => $izinCount,
            'sakit' => $sakitCount,
            'alpa' => $alpaCount,
            'hadir_pct' => $totalStudents > 0 ? round((($hadirCount + $terlambatCount) / $totalStudents) * 100, 1) : 0,
            'izin_pct' => $totalStudents > 0 ? round(($izinCount / $totalStudents) * 100, 1) : 0,
            'sakit_pct' => $totalStudents > 0 ? round(($sakitCount / $totalStudents) * 100, 1) : 0,
            'alpa_pct' => $totalStudents > 0 ? round(($alpaCount / $totalStudents) * 100, 1) : 0,
        ];

        // Kehadiran per Tingkat Kelas (X, XI, XII)
        $grades = ['X', 'XI', 'XII'];
        $gradeStats = [];
        foreach ($grades as $grade) {
            $classIds = SchoolClass::where('grade', $grade)->pluck('id');
            $gradeStudentCount = Student::whereIn('class_id', $classIds)->where('is_active', true)->count();
            $gradePresent = Attendance::whereIn('student_id', Student::whereIn('class_id', $classIds)->pluck('id'))
                ->whereDate('date', $today)
                ->whereIn('status', ['HADIR', 'TERLAMBAT'])
                ->count();
            $gradeStats[$grade] = [
                'total' => $gradeStudentCount,
                'present' => $gradePresent,
                'percentage' => $gradeStudentCount > 0 ? round(($gradePresent / $gradeStudentCount) * 100, 1) : 0,
            ];
        }

        // Statistik Tata Tertib
        $totalVerifiedAchievements = Achievement::where('status', 'DIVERIFIKASI')->count();
        $totalAchievementPoints = (int) Achievement::where('status', 'DIVERIFIKASI')->sum('points');
        $totalVerifiedViolations = Violation::where('status', 'DIVERIFIKASI')->count();
        $totalViolationPoints = (int) Violation::where('status', 'DIVERIFIKASI')->sum('points');

        // Siswa yang perlu perhatian / bimbingan khusus (Poin pelanggaran >= 75)
        $studentsNeedingAttention = Student::with(['schoolClass', 'violations'])
            ->where('is_active', true)
            ->get()
            ->filter(fn ($s) => $s->totalViolationPoints() >= 75)
            ->sortByDesc(fn ($s) => $s->totalViolationPoints())
            ->take(8);

        // Top 8 Siswa Berprestasi Sekolah
        $topAchievers = Student::with(['schoolClass', 'achievements' => fn ($q) => $q->where('status', 'DIVERIFIKASI')])
            ->where('is_active', true)
            ->get()
            ->map(function ($st) {
                $points = (int) $st->achievements->sum('points');

                return [
                    'student' => $st,
                    'points' => $points,
                    'count' => $st->achievements->count(),
                    'reward_status' => $st->reward_status,
                ];
            })
            ->sortByDesc('points')
            ->take(8);

        // 7 Kebiasaan Anak Indonesia Hebat
        $habits = Habit::orderBy('order_number')->get();
        $todayHabitLogs = HabitDailyLog::where('date', $today)->get();
        $completedHabitsCount = $todayHabitLogs->where('is_completed', true)->count();
        $totalExpectedHabits = max(1, $totalStudents * count($habits));
        $habitCompletionRate = round(($completedHabitsCount / $totalExpectedHabits) * 100, 1);

        // Kasus Pembinaan Aktif
        $activeGuidanceCases = GuidanceRecord::with(['student.schoolClass', 'counselor'])
            ->where('status', 'DALAM_PROSES')
            ->orderByDesc('date')
            ->take(5)
            ->get();

        // 5 Pelanggaran & Prestasi Terkini untuk Monitoring
        $recentViolations = Violation::with(['student.schoolClass', 'category'])
            ->orderByDesc('created_at')
            ->take(5)
            ->get();
        $recentAchievements = Achievement::with(['student.schoolClass', 'category'])
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        // Siswa Anomali: Sering Alpa / Terindikasi Membolos (Total Alpa >= 3)
        $chronicAlpaStudents = Student::with('schoolClass')
            ->where('is_active', true)
            ->whereHas('attendances', function ($q) {
                $q->where('status', 'ALPA');
            }, '>=', 3)
            ->withCount(['attendances as total_alpa' => function ($q) {
                $q->where('status', 'ALPA');
            }])
            ->orderByDesc('total_alpa')
            ->take(6)
            ->get();

        // Siswa Ambang Batas Kritis (SP 1, SP 2, SP 3: Poin >= 125)
        $criticalGuidanceStudents = Student::with(['schoolClass', 'violations'])
            ->where('is_active', true)
            ->get()
            ->filter(fn ($s) => $s->totalViolationPoints() >= 125)
            ->sortByDesc(fn ($s) => $s->totalViolationPoints())
            ->take(6);

        $analytics = $this->getDashboardAnalytics(null);
        $worshipTahfidzSummary = $this->getWorshipTahfidzDashboardData(null, null);
        $lmsLibraryData = $this->getLmsLibraryDashboardData(Auth::user());
        $schoolAgendasData = $this->getTodayAgendasAndActivitiesData();

        return array_merge(compact(
            'totalStudents',
            'attendanceStats',
            'gradeStats',
            'totalVerifiedAchievements',
            'totalAchievementPoints',
            'totalVerifiedViolations',
            'totalViolationPoints',
            'studentsNeedingAttention',
            'topAchievers',
            'habits',
            'completedHabitsCount',
            'habitCompletionRate',
            'activeGuidanceCases',
            'recentViolations',
            'recentAchievements',
            'worshipTahfidzSummary',
            'chronicAlpaStudents',
            'criticalGuidanceStudents',
            'lmsLibraryData',
            'schoolAgendasData'
        ), $analytics);
    }

    /**
     * Dashboard Kesiswaan
     */
    public function studentAffairsDashboard(): View
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $totalStudents = Student::count();

        $todayAttendances = Attendance::where('date', $today)->get();
        $presentToday = $todayAttendances->where('status', 'HADIR')->count();
        $lateToday = $todayAttendances->where('status', 'TERLAMBAT')->count();
        $attendanceRateToday = $totalStudents > 0 ? round((($presentToday + $lateToday) / $totalStudents) * 100, 1) : 0;

        $totalVerifiedAchievements = Achievement::where('status', 'DIVERIFIKASI')->count();
        $totalAchievementPoints = (int) Achievement::where('status', 'DIVERIFIKASI')->sum('points');

        $totalVerifiedViolations = Violation::where('status', 'DIVERIFIKASI')->count();
        $totalViolationPoints = (int) Violation::where('status', 'DIVERIFIKASI')->sum('points');

        $highRiskStudents = Student::with(['schoolClass'])
            ->get()
            ->filter(fn ($s) => $s->totalViolationPoints() >= 125)
            ->sortByDesc(fn ($s) => $s->totalViolationPoints());

        $analytics = $this->getDashboardAnalytics(null);
        $lmsLibraryData = $this->getLmsLibraryDashboardData(Auth::user());
        $schoolAgendasData = $this->getTodayAgendasAndActivitiesData();
        $featureSummary = $this->getSisma1leFeatureSummary(Auth::user());

        return view('dashboards.kesiswaan', array_merge(compact(
            'totalStudents',
            'presentToday',
            'lateToday',
            'attendanceRateToday',
            'totalVerifiedAchievements',
            'totalAchievementPoints',
            'totalVerifiedViolations',
            'totalViolationPoints',
            'highRiskStudents',
            'lmsLibraryData',
            'schoolAgendasData',
            'featureSummary'
        ), $analytics));
    }

    /**
     * Dashboard Wakasek Bid. Kurikulum (Akademik, KBM, Tahfidz & AI Raport)
     */
    public function curriculumDashboard(): View
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $totalStudents = Student::where('is_active', true)->count();
        $totalClasses = SchoolClass::count();
        $activeYear = AcademicYear::where('is_active', true)->first();

        $todayAttendances = Attendance::where('date', $today)->get();
        $presentToday = $todayAttendances->where('status', 'HADIR')->count();
        $lateToday = $todayAttendances->where('status', 'TERLAMBAT')->count();
        $attendanceRateToday = $totalStudents > 0 ? round((($presentToday + $lateToday) / $totalStudents) * 100, 1) : 0;

        // Kehadiran per jenjang (Tingkat X, XI, XII)
        $classes = SchoolClass::withCount(['students' => fn ($q) => $q->where('is_active', true)])->get();
        $gradeStats = [
            'X' => ['total' => 0, 'present' => 0, 'rate' => 0],
            'XI' => ['total' => 0, 'present' => 0, 'rate' => 0],
            'XII' => ['total' => 0, 'present' => 0, 'rate' => 0],
        ];

        foreach (['X', 'XI', 'XII'] as $grade) {
            $gradeClasses = $classes->filter(fn ($c) => str_starts_with(strtoupper($c->name), $grade.' ') || strtoupper($c->name) === $grade || str_starts_with(strtoupper($c->name), $grade.'-'));
            $gradeClassIds = $gradeClasses->pluck('id');
            $gradeTotalStudents = Student::whereIn('class_id', $gradeClassIds)->where('is_active', true)->count();
            $gradePresent = Attendance::whereIn('class_id', $gradeClassIds)->where('date', $today)->whereIn('status', ['HADIR', 'TERLAMBAT'])->count();
            $gradeStats[$grade] = [
                'total' => $gradeTotalStudents,
                'present' => $gradePresent,
                'rate' => $gradeTotalStudents > 0 ? round(($gradePresent / $gradeTotalStudents) * 100, 1) : 0,
            ];
        }

        // Tahfidz & Keagamaan
        $totalTahfidzRecords = QuranTahfidzRecord::count();
        $recentTahfidz = QuranTahfidzRecord::with(['student.schoolClass', 'examiner'])
            ->orderByDesc('deposit_date')
            ->orderByDesc('deposit_time')
            ->take(6)
            ->get();

        // Top Capaian Siswa & Analytics
        $analytics = $this->getDashboardAnalytics(null);
        $lmsLibraryData = $this->getLmsLibraryDashboardData(Auth::user());
        $schoolAgendasData = $this->getTodayAgendasAndActivitiesData();
        $featureSummary = $this->getSisma1leFeatureSummary(Auth::user());

        return view('dashboards.wakasek_kurikulum', array_merge(compact(
            'totalStudents',
            'totalClasses',
            'activeYear',
            'presentToday',
            'lateToday',
            'attendanceRateToday',
            'gradeStats',
            'totalTahfidzRecords',
            'recentTahfidz',
            'classes',
            'lmsLibraryData',
            'schoolAgendasData',
            'featureSummary'
        ), $analytics));
    }

    /**
     * Dashboard Wakasek Bid. Humas (Kemitraan, Publikasi Prestasi & Portal Orang Tua)
     */
    public function publicRelationsDashboard(): View
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $totalStudents = Student::where('is_active', true)->count();
        $totalParents = ParentGuardian::count();

        // Prestasi Siswa Terverifikasi (R1-R10)
        $totalVerifiedAchievements = Achievement::where('status', 'DIVERIFIKASI')->count();
        $totalAchievementPoints = (int) Achievement::where('status', 'DIVERIFIKASI')->sum('points');
        $recentAchievements = Achievement::with(['student.schoolClass', 'category'])
            ->where('status', 'DIVERIFIKASI')
            ->orderByDesc('date')
            ->take(8)
            ->get();

        // Top 10 Bintang Prestasi (Top Achievers) Siap Publikasi
        $topAchievers = Student::with(['schoolClass', 'achievements' => fn ($q) => $q->where('status', 'DIVERIFIKASI')])
            ->where('is_active', true)
            ->get()
            ->map(function ($st) {
                $points = (int) $st->achievements->sum('points');

                return [
                    'student' => $st,
                    'points' => $points,
                    'count' => $st->achievements->count(),
                    'reward_status' => $st->reward_status,
                ];
            })
            ->filter(fn ($item) => $item['points'] > 0)
            ->sortByDesc('points')
            ->take(10)
            ->values();

        // Tingkat Kehadiran Sekolah
        $todayAttendances = Attendance::where('date', $today)->get();
        $presentToday = $todayAttendances->where('status', 'HADIR')->count();
        $lateToday = $todayAttendances->where('status', 'TERLAMBAT')->count();
        $attendanceRateToday = $totalStudents > 0 ? round((($presentToday + $lateToday) / $totalStudents) * 100, 1) : 0;

        $analytics = $this->getDashboardAnalytics(null);
        $schoolAgendasData = $this->getTodayAgendasAndActivitiesData();
        $featureSummary = $this->getSisma1leFeatureSummary(Auth::user());

        return view('dashboards.wakasek_humas', array_merge(compact(
            'totalStudents',
            'totalParents',
            'totalVerifiedAchievements',
            'totalAchievementPoints',
            'recentAchievements',
            'topAchievers',
            'presentToday',
            'lateToday',
            'attendanceRateToday',
            'schoolAgendasData',
            'featureSummary'
        ), $analytics));
    }

    /**
     * Dashboard Wakasek Bid. Sarpras (Infrastruktur Mesin IoT, Scanner, & Geofence)
     */
    public function facilitiesDashboard(): View
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $totalStudents = Student::where('is_active', true)->count();

        // IoT Devices (10 Mesin RFID & 10 Mesin QR Code)
        $devices = AttendanceDevice::orderBy('device_type')->orderBy('device_name')->get();
        $rfidDevicesCount = AttendanceDevice::rfid()->count();
        $qrDevicesCount = AttendanceDevice::barcode()->count();
        try {
            $activeDevicesCount = AttendanceDevice::active()->count();
        } catch (\Throwable) {
            $activeDevicesCount = AttendanceDevice::whereIn('status', ['ONLINE', '1', 'TRUE', 'AKTIF'])->count();
        }

        // Metode Presensi Hari Ini
        $rfidScansToday = AttendanceRfidLog::whereDate('scanned_at', $today)->count();
        $qrScansToday = AttendanceQrLog::whereDate('scanned_at', $today)->count();
        $selfieScansToday = AttendanceSelfie::whereDate('created_at', $today)->count();

        $todayAttendances = Attendance::where('date', $today)->get();
        $presentToday = $todayAttendances->where('status', 'HADIR')->count();
        $lateToday = $todayAttendances->where('status', 'TERLAMBAT')->count();
        $attendanceRateToday = $totalStudents > 0 ? round((($presentToday + $lateToday) / $totalStudents) * 100, 1) : 0;

        // Lokasi Geofence Presensi
        $location = AttendanceLocation::first();

        // Fasilitas Ekstrakurikuler
        $extracurricularsCount = Extracurricular::where('is_active', true)->count();

        $analytics = $this->getDashboardAnalytics(null);
        $schoolAgendasData = $this->getTodayAgendasAndActivitiesData();
        $featureSummary = $this->getSisma1leFeatureSummary(Auth::user());

        return view('dashboards.wakasek_sarpras', array_merge(compact(
            'totalStudents',
            'devices',
            'rfidDevicesCount',
            'qrDevicesCount',
            'activeDevicesCount',
            'rfidScansToday',
            'qrScansToday',
            'selfieScansToday',
            'presentToday',
            'lateToday',
            'attendanceRateToday',
            'location',
            'extracurricularsCount',
            'schoolAgendasData',
            'featureSummary'
        ), $analytics));
    }

    /**
     * Dashboard Orang Tua
     */
    public function parentDashboard(?Request $request = null): View
    {
        $req = $request ?? request();
        $user = Auth::user();
        $parentProfile = $user->parentProfile ?? ParentGuardian::first();
        $student = $parentProfile?->student ?? Student::first();
        $now = Carbon::today('Asia/Jakarta');
        $today = $now->toDateString();

        $todayAttendance = $student ? Attendance::where('student_id', $student->id)
            ->where('date', $today)
            ->first() : null;

        $achievements = $student ? $student->achievements()->where('status', 'DIVERIFIKASI')->orderByDesc('date')->get() : collect();
        $violations = $student ? $student->violations()->where('status', 'DIVERIFIKASI')->orderByDesc('date')->get() : collect();
        $guidanceRecords = $student ? $student->guidanceRecords()->orderByDesc('date')->get() : collect();

        // 7 Kebiasaan Hari Ini
        $habits = Habit::orderBy('order_number')->get();
        $todayHabitLogs = $student ? HabitDailyLog::where('student_id', $student->id)
            ->where('date', $today)
            ->get()
            ->keyBy('habit_id') : collect();

        // Papan Peringkat Prestasi Keseluruhan Siswa (Top Achievers Sekolah)
        $allAchievers = Student::with(['schoolClass', 'achievements' => fn ($q) => $q->where('status', 'DIVERIFIKASI')])
            ->where('is_active', true)
            ->get()
            ->map(function ($st) {
                $points = (int) $st->achievements->sum('points');

                return [
                    'student' => $st,
                    'points' => $points,
                    'count' => $st->achievements->count(),
                    'reward_status' => $st->reward_status,
                ];
            })
            ->sortByDesc('points')
            ->values();

        $studentRank = ($student && $allAchievers->isNotEmpty())
            ? $allAchievers->search(fn ($item) => $item['student']->id === $student->id)
            : false;
        $studentRank = $studentRank !== false ? ($studentRank + 1) : null;
        $totalSchoolStudents = $allAchievers->count();
        $topAchievers = $allAchievers->take(10);
        $worshipTahfidzSummary = $this->getWorshipTahfidzDashboardData(null, $student?->id);

        // Rekapitulasi Presensi Kehadiran Anak (Harian, Mingguan, Bulanan, Custom)
        $attPeriod = $req->input('att_period', 'monthly');
        if (! in_array($attPeriod, ['daily', 'weekly', 'monthly', 'custom'], true)) {
            $attPeriod = 'monthly';
        }

        $attDate = $req->input('att_date', $now->toDateString());
        $attWeekDate = $req->input('att_week_date', $now->toDateString());
        $attMonth = (int) $req->input('att_month', $now->month);
        $attYear = (int) $req->input('att_year', $now->year);
        $attStartDate = $req->input('att_start_date', $now->copy()->subDays(14)->toDateString());
        $attEndDate = $req->input('att_end_date', $now->toDateString());

        if ($attPeriod === 'daily') {
            try {
                $parsedDate = Carbon::parse($attDate, 'Asia/Jakarta');
            } catch (\Exception $e) {
                $parsedDate = $now->copy();
            }
            $startDate = $parsedDate->toDateString();
            $endDate = $parsedDate->toDateString();
            $periodLabel = 'Harian: '.$parsedDate->translatedFormat('l, d F Y');
        } elseif ($attPeriod === 'weekly') {
            try {
                $parsedWeek = Carbon::parse($attWeekDate, 'Asia/Jakarta');
            } catch (\Exception $e) {
                $parsedWeek = $now->copy();
            }
            $startWeek = $parsedWeek->copy()->startOfWeek(Carbon::MONDAY);
            $endWeek = $parsedWeek->copy()->endOfWeek(Carbon::SUNDAY);
            $startDate = $startWeek->toDateString();
            $endDate = $endWeek->toDateString();
            $periodLabel = 'Mingguan: '.$startWeek->translatedFormat('d M').' - '.$endWeek->translatedFormat('d M Y');
        } elseif ($attPeriod === 'monthly') {
            if ($attMonth < 1 || $attMonth > 12) {
                $attMonth = (int) $now->month;
            }
            if ($attYear < 2020 || $attYear > 2035) {
                $attYear = (int) $now->year;
            }
            $parsedMonth = Carbon::createFromDate($attYear, $attMonth, 1, 'Asia/Jakarta');
            $startDate = $parsedMonth->copy()->startOfMonth()->toDateString();
            $endDate = $parsedMonth->copy()->endOfMonth()->toDateString();
            $periodLabel = 'Bulanan: '.$parsedMonth->translatedFormat('F Y');
        } else { // 'custom'
            try {
                $parsedStart = Carbon::parse($attStartDate, 'Asia/Jakarta');
                $parsedEnd = Carbon::parse($attEndDate, 'Asia/Jakarta');
            } catch (\Exception $e) {
                $parsedStart = $now->copy()->subDays(14);
                $parsedEnd = $now->copy();
            }
            if ($parsedStart->gt($parsedEnd)) {
                $temp = $parsedStart;
                $parsedStart = $parsedEnd;
                $parsedEnd = $temp;
            }
            $startDate = $parsedStart->toDateString();
            $endDate = $parsedEnd->toDateString();
            $periodLabel = 'Kustom: '.$parsedStart->translatedFormat('d M Y').' s.d. '.$parsedEnd->translatedFormat('d M Y');
        }

        $periodAttendances = collect();
        if ($student) {
            $periodAttendances = Attendance::where('student_id', $student->id)
                ->whereDate('date', '>=', $startDate)
                ->whereDate('date', '<=', $endDate)
                ->orderByDesc('date')
                ->orderByDesc('time')
                ->get();
        }

        $totalRecorded = $periodAttendances->count();
        $totalHadir = $periodAttendances->where('status', 'HADIR')->count();
        $totalTerlambat = $periodAttendances->where('status', 'TERLAMBAT')->count();
        $totalIzin = $periodAttendances->where('status', 'IZIN')->count();
        $totalSakit = $periodAttendances->where('status', 'SAKIT')->count();
        $totalAlpa = $periodAttendances->where('status', 'ALPA')->count();
        $totalPulangCepat = $periodAttendances->where('is_early_leave', true)->count();
        $attendanceRate = $totalRecorded > 0
            ? round((($totalHadir + $totalTerlambat) / $totalRecorded) * 100, 1)
            : 0.0;

        $attStats = [
            'total' => $totalRecorded,
            'hadir' => $totalHadir,
            'terlambat' => $totalTerlambat,
            'izin' => $totalIzin,
            'sakit' => $totalSakit,
            'alpa' => $totalAlpa,
            'pulang_cepat' => $totalPulangCepat,
            'rate' => $attendanceRate,
        ];

        // Rekapitulasi Ibadah & Tahfidz Periode Terpilih
        $periodWorshipAttendances = collect();
        $periodTahfidzRecords = collect();
        $dhuhaTotal = 0;
        $dhuhaHadir = 0;
        $dhuhaRate = 0.0;
        $dzuhurTotal = 0;
        $dzuhurHadir = 0;
        $dzuhurRate = 0.0;
        $keputrianTotal = 0;
        $keputrianHadir = 0;
        $keputrianRate = 0.0;
        $completedSurahsCount = 0;
        $targetSurahsCount = 37;
        $tahfidzProgressPct = 0.0;

        if ($student) {
            $periodWorshipAttendances = WorshipAttendance::where('student_id', $student->id)
                ->whereDate('date', '>=', $startDate)
                ->whereDate('date', '<=', $endDate)
                ->orderByDesc('date')
                ->orderByDesc('time')
                ->get();

            $dhuhaRecords = $periodWorshipAttendances->where('activity_type', WorshipAttendance::ACTIVITY_DHUHA);
            $dhuhaTotal = $dhuhaRecords->count();
            $dhuhaHadir = $dhuhaRecords->whereIn('status', ['HADIR', 'TERLAMBAT'])->count();
            $dhuhaRate = $dhuhaTotal > 0 ? round(($dhuhaHadir / $dhuhaTotal) * 100, 1) : 0.0;

            $dzuhurRecords = $periodWorshipAttendances->where('activity_type', WorshipAttendance::ACTIVITY_DZUHUR_JUMAT);
            $dzuhurTotal = $dzuhurRecords->count();
            $dzuhurHadir = $dzuhurRecords->whereIn('status', ['HADIR', 'TERLAMBAT'])->count();
            $dzuhurRate = $dzuhurTotal > 0 ? round(($dzuhurHadir / $dzuhurTotal) * 100, 1) : 0.0;

            $keputrianRecords = $periodWorshipAttendances->where('activity_type', WorshipAttendance::ACTIVITY_KEPUTRIAN);
            $keputrianTotal = $keputrianRecords->count();
            $keputrianHadir = $keputrianRecords->whereIn('status', ['HADIR', 'TERLAMBAT'])->count();
            $keputrianRate = $keputrianTotal > 0 ? round(($keputrianHadir / $keputrianTotal) * 100, 1) : 0.0;

            $periodTahfidzRecords = QuranTahfidzRecord::where('student_id', $student->id)
                ->whereDate('deposit_date', '>=', $startDate)
                ->whereDate('deposit_date', '<=', $endDate)
                ->orderByDesc('deposit_date')
                ->orderByDesc('deposit_time')
                ->get();

            $targetGrade = $student->getNormalizedGrade() ?: 'X';
            $tahfidzAnalysis = QuranTahfidzRecord::getStudentJuz30Analysis($student, $targetGrade);
            $targetSurahsCount = $tahfidzAnalysis['total_surahs'] ?: 37;
            $completedSurahsCount = $tahfidzAnalysis['total_completed_surahs'];
            $tahfidzProgressPct = $tahfidzAnalysis['overall_percentage'];
        }

        $worshipStats = [
            'dhuha' => [
                'total' => $dhuhaTotal,
                'hadir' => $dhuhaHadir,
                'rate' => $dhuhaRate,
                'records' => $student ? $periodWorshipAttendances->where('activity_type', WorshipAttendance::ACTIVITY_DHUHA) : collect(),
            ],
            'dzuhur' => [
                'total' => $dzuhurTotal,
                'hadir' => $dzuhurHadir,
                'rate' => $dzuhurRate,
                'records' => $student ? $periodWorshipAttendances->where('activity_type', WorshipAttendance::ACTIVITY_DZUHUR_JUMAT) : collect(),
            ],
            'keputrian' => [
                'total' => $keputrianTotal,
                'hadir' => $keputrianHadir,
                'rate' => $keputrianRate,
                'records' => $student ? $periodWorshipAttendances->where('activity_type', WorshipAttendance::ACTIVITY_KEPUTRIAN) : collect(),
            ],
            'tahfidz' => [
                'period_count' => $periodTahfidzRecords->count(),
                'completed_surahs_count' => $completedSurahsCount,
                'target_surahs_count' => $targetSurahsCount,
                'progress_pct' => $tahfidzProgressPct,
                'student_grade' => $targetGrade,
                'records' => $periodTahfidzRecords,
            ],
            'all_worship_records' => $periodWorshipAttendances,
        ];

        $featureSummary = $this->getSisma1leFeatureSummary($user, $student?->class_id, $student);

        return view('dashboards.parent', compact(
            'parentProfile',
            'student',
            'todayAttendance',
            'achievements',
            'violations',
            'guidanceRecords',
            'habits',
            'todayHabitLogs',
            'topAchievers',
            'studentRank',
            'totalSchoolStudents',
            'worshipTahfidzSummary',
            'attPeriod',
            'periodLabel',
            'startDate',
            'endDate',
            'attStats',
            'periodAttendances',
            'worshipStats',
            'attDate',
            'attWeekDate',
            'attMonth',
            'attYear',
            'attStartDate',
            'attEndDate',
            'featureSummary'
        ));
    }

    /**
     * Dashboard Admin & Super Admin
     */
    public function adminDashboard(): View
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $totalStudents = Student::where('is_active', true)->count();
        $todayAttendances = Attendance::whereDate('date', $today)->get();

        $hadirCount = $todayAttendances->where('status', 'HADIR')->count();
        $terlambatCount = $todayAttendances->where('status', 'TERLAMBAT')->count();
        $izinCount = $todayAttendances->where('status', 'IZIN')->count();
        $sakitCount = $todayAttendances->where('status', 'SAKIT')->count();
        $alpaCount = max(0, $totalStudents - ($hadirCount + $terlambatCount + $izinCount + $sakitCount));

        $attendanceStats = [
            'total_students' => $totalStudents,
            'hadir' => $hadirCount + $terlambatCount,
            'hadir_tepat_waktu' => $hadirCount,
            'terlambat' => $terlambatCount,
            'izin' => $izinCount,
            'sakit' => $sakitCount,
            'alpa' => $alpaCount,
            'hadir_pct' => $totalStudents > 0 ? round((($hadirCount + $terlambatCount) / $totalStudents) * 100, 1) : 0,
            'izin_pct' => $totalStudents > 0 ? round(($izinCount / $totalStudents) * 100, 1) : 0,
            'sakit_pct' => $totalStudents > 0 ? round(($sakitCount / $totalStudents) * 100, 1) : 0,
            'alpa_pct' => $totalStudents > 0 ? round(($alpaCount / $totalStudents) * 100, 1) : 0,
        ];

        // Realtime Prestasi & Pelanggaran
        $totalVerifiedAchievements = Achievement::where('status', 'DIVERIFIKASI')->count();
        $totalAchievementPoints = (int) Achievement::where('status', 'DIVERIFIKASI')->sum('points');

        $totalVerifiedViolations = Violation::where('status', 'DIVERIFIKASI')->count();
        $totalViolationPoints = (int) Violation::where('status', 'DIVERIFIKASI')->sum('points');

        $disciplineStats = [
            'total_achievements' => $totalVerifiedAchievements,
            'total_achievement_points' => $totalAchievementPoints,
            'total_violations' => $totalVerifiedViolations,
            'total_violation_points' => $totalViolationPoints,
        ];

        // 5 Pelanggaran Terkini
        $recentViolations = Violation::with(['student.schoolClass', 'category'])
            ->where('status', 'DIVERIFIKASI')
            ->orderByDesc('date')
            ->take(5)
            ->get();

        $stats = [
            'total_students' => $totalStudents,
            'total_teachers' => Teacher::count(),
            'total_classes' => SchoolClass::count(),
            'today_attendances' => $todayAttendances->count(),
            'today_present' => $hadirCount + $terlambatCount,
            'today_on_time' => $hadirCount,
            'today_late' => $terlambatCount,
            'pending_verifications' => Attendance::where('verification_status', 'PERLU_VERIFIKASI')->count()
                + Achievement::where('status', 'MENUNGGU_VERIFIKASI')->count()
                + Violation::where('status', 'MENUNGGU_VERIFIKASI')->count(),
        ];

        $location = AttendanceLocation::primary();
        $devices = AttendanceDevice::all();
        $recentAudits = AuditLog::with('user')->orderByDesc('created_at')->take(8)->get();

        $analytics = $this->getDashboardAnalytics(null);
        $worshipTahfidzSummary = $this->getWorshipTahfidzDashboardData(null, null);
        $lmsLibraryData = $this->getLmsLibraryDashboardData(Auth::user());
        $schoolAgendasData = $this->getTodayAgendasAndActivitiesData();
        $featureSummary = $this->getSisma1leFeatureSummary(Auth::user());

        return view('dashboards.admin', array_merge(compact(
            'stats',
            'attendanceStats',
            'disciplineStats',
            'recentViolations',
            'location',
            'devices',
            'recentAudits',
            'worshipTahfidzSummary',
            'lmsLibraryData',
            'schoolAgendasData',
            'featureSummary'
        ), $analytics));
    }

    /**
     * Helper analytics for dashboards (Presensi ranking, Tata Tertib ranking & frequent items, 7 Karakter)
     */
    protected function getDashboardAnalytics(?int $classId = null): array
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();

        // 1. Presensi Rankings: Alpa, Izin, Sakit
        $topAlpaStudents = Student::with('schoolClass')
            ->when($classId !== null, fn ($q) => $q->where('class_id', $classId))
            ->whereHas('attendances', fn ($q) => $q->where('status', 'ALPA'))
            ->withCount(['attendances as count' => fn ($q) => $q->where('status', 'ALPA')])
            ->orderByDesc('count')
            ->take(5)
            ->get();

        $topIzinStudents = Student::with('schoolClass')
            ->when($classId !== null, fn ($q) => $q->where('class_id', $classId))
            ->whereHas('attendances', fn ($q) => $q->where('status', 'IZIN'))
            ->withCount(['attendances as count' => fn ($q) => $q->where('status', 'IZIN')])
            ->orderByDesc('count')
            ->take(5)
            ->get();

        $topSakitStudents = Student::with('schoolClass')
            ->when($classId !== null, fn ($q) => $q->where('class_id', $classId))
            ->whereHas('attendances', fn ($q) => $q->where('status', 'SAKIT'))
            ->withCount(['attendances as count' => fn ($q) => $q->where('status', 'SAKIT')])
            ->orderByDesc('count')
            ->take(5)
            ->get();

        // 2. Tata Tertib: Rangking Prestasi, Pelanggaran, Mendekati/Mendapatkan Penghargaan & Peringatan
        $allStudents = Student::with(['schoolClass', 'achievements', 'violations'])
            ->where('is_active', true)
            ->when($classId !== null, fn ($q) => $q->where('class_id', $classId))
            ->get();

        $topAchievers = $allStudents->map(function ($s) {
            return [
                'student' => $s,
                'points' => $s->totalAchievementPoints(),
                'count' => $s->achievements->where('status', 'DIVERIFIKASI')->count(),
                'reward_status' => $s->reward_status,
            ];
        })->filter(fn ($x) => $x['points'] > 0)->sortByDesc('points')->take(5)->values();

        $topViolators = $allStudents->map(function ($s) {
            return [
                'student' => $s,
                'points' => $s->totalViolationPoints(),
                'count' => $s->violations->where('status', 'DIVERIFIKASI')->count(),
                'guidance_status' => $s->guidance_status,
            ];
        })->filter(fn ($x) => $x['points'] > 0)->sortByDesc('points')->take(5)->values();

        // Siswa Mendekati (>= 100) atau Mendapatkan Penghargaan (>= 125)
        $approachingOrAwardedStudents = $allStudents->map(function ($s) {
            $pts = $s->totalAchievementPoints();

            return [
                'student' => $s,
                'points' => $pts,
                'reward_status' => $s->reward_status,
                'is_awarded' => $pts >= 125,
            ];
        })->filter(fn ($x) => $x['points'] >= 100)->sortByDesc('points')->take(8)->values();

        // Siswa Mendekati Peringatan (>= 40) atau Mendapatkan Sanksi/Pembinaan (>= 75)
        $approachingOrWarnedStudents = $allStudents->map(function ($s) {
            $pts = $s->totalViolationPoints();

            return [
                'student' => $s,
                'points' => $pts,
                'guidance_status' => $s->guidance_status,
                'is_warned' => $pts >= 75,
            ];
        })->filter(fn ($x) => $x['points'] >= 40)->sortByDesc('points')->take(8)->values();

        // Prestasi & Pelanggaran sering dilakukan
        $frequentAchievements = Achievement::where('status', 'DIVERIFIKASI')
            ->when($classId !== null, fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('class_id', $classId)))
            ->select('title', 'level', DB::raw('count(*) as total_count'), DB::raw('sum(points) as total_points'))
            ->groupBy('title', 'level')
            ->orderByDesc('total_count')
            ->take(5)
            ->get();

        $frequentViolations = Violation::where('status', 'DIVERIFIKASI')
            ->when($classId !== null, fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('class_id', $classId)))
            ->select('title', DB::raw('count(*) as total_count'), DB::raw('sum(points) as total_points'))
            ->groupBy('title')
            ->orderByDesc('total_count')
            ->take(5)
            ->get();

        // 3. Karakter 7 Kebiasaan Anak Indonesia Hebat
        $habits = Habit::orderBy('order_number')->get();
        $totalEligibleStudents = $classId !== null
            ? Student::where('class_id', $classId)->where('is_active', true)->count()
            : Student::where('is_active', true)->count();

        $habitStats = $habits->map(function ($h) use ($totalEligibleStudents, $classId, $today) {
            $q = HabitDailyLog::where('habit_id', $h->id)
                ->where('date', $today)
                ->where('is_completed', true);
            if ($classId !== null) {
                $q->whereHas('student', fn ($sq) => $sq->where('class_id', $classId));
            }
            $completedCount = $q->count();
            $percentage = $totalEligibleStudents > 0 ? round(($completedCount / $totalEligibleStudents) * 100, 1) : 0;

            return [
                'habit' => $h,
                'completed_count' => $completedCount,
                'total_students' => $totalEligibleStudents,
                'percentage' => $percentage,
            ];
        });

        $overallHabitPercentage = count($habitStats) > 0 ? round($habitStats->avg('percentage'), 1) : 0;
        $totalCompletedHabits = $habitStats->sum('completed_count');
        $totalExpectedHabits = $totalEligibleStudents * count($habits);
        $highestHabit = $habitStats->sortByDesc('percentage')->first();
        $lowestHabit = $habitStats->sortBy('percentage')->first();

        return compact(
            'topAlpaStudents',
            'topIzinStudents',
            'topSakitStudents',
            'topAchievers',
            'topViolators',
            'frequentAchievements',
            'frequentViolations',
            'approachingOrAwardedStudents',
            'approachingOrWarnedStudents',
            'habits',
            'habitStats',
            'overallHabitPercentage',
            'totalCompletedHabits',
            'totalExpectedHabits',
            'highestHabit',
            'lowestHabit'
        );
    }

    /**
     * Data Agenda, Kalender Akademik, & Kegiatan Sekolah Terupdate Hari Ini
     */
    public function getTodayAgendasAndActivitiesData(): array
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $todayCarbon = Carbon::today('Asia/Jakarta');
        $todayDayOfWeek = $todayCarbon->dayOfWeek;
        $dayNameMap = [
            Carbon::SUNDAY => 'Minggu',
            Carbon::MONDAY => 'Senin',
            Carbon::TUESDAY => 'Selasa',
            Carbon::WEDNESDAY => 'Rabu',
            Carbon::THURSDAY => 'Kamis',
            Carbon::FRIDAY => 'Jumat',
            Carbon::SATURDAY => 'Sabtu',
        ];
        $todayDayName = $dayNameMap[$todayDayOfWeek] ?? 'Senin';

        // 1. Agenda Pembelajaran Kelas Hari Ini (ClassLearningAgenda)
        $todayLearningAgendas = class_exists(ClassLearningAgenda::class) && Schema::hasTable('class_learning_agendas')
            ? ClassLearningAgenda::with(['teacher'])->whereDate('date', $today)->orderBy('time_slot')->take(10)->get()
            : collect();

        // 2. Kalender & Agenda Resmi Sekolah Hari Ini (SchoolHoliday active)
        $activeHolidaysToday = class_exists(SchoolHoliday::class) && Schema::hasTable('school_holidays')
            ? SchoolHoliday::active()
                ->whereDate('start_date', '<=', $today)
                ->whereDate('end_date', '>=', $today)
                ->get()
            : collect();

        // 3. Agenda Mendatang (Upcoming 14 Hari)
        $upcomingEvents = class_exists(SchoolHoliday::class) && Schema::hasTable('school_holidays')
            ? SchoolHoliday::active()
                ->whereDate('start_date', '>', $today)
                ->whereDate('start_date', '<=', $todayCarbon->copy()->addDays(14)->toDateString())
                ->orderBy('start_date')
                ->take(5)
                ->get()
            : collect();

        // 4. Petugas Piket Hari Ini
        $todayPicketOfficers = class_exists(PicketSchedule::class) && Schema::hasTable('picket_schedules')
            ? PicketSchedule::active()->forDay($todayDayName)->with(['teacher', 'user'])->get()
            : collect();

        // 5. Konseling BK Terjadwal Hari Ini
        $todayCounselingSessions = class_exists(BkCounselingSession::class) && Schema::hasTable('bk_counseling_sessions')
            ? BkCounselingSession::with(['student.schoolClass', 'counselor'])
                ->whereDate('date', $today)
                ->take(5)
                ->get()
            : collect();

        return [
            'today_date' => $today,
            'today_formatted' => $todayCarbon->locale('id')->translatedFormat('l, d F Y'),
            'today_day_name' => $todayDayName,
            'learning_agendas' => $todayLearningAgendas,
            'active_holidays' => $activeHolidaysToday,
            'upcoming_events' => $upcomingEvents,
            'picket_officers' => $todayPicketOfficers,
            'counseling_sessions' => $todayCounselingSessions,
            'is_holiday_today' => $activeHolidaysToday->isNotEmpty(),
            'total_learning_agendas' => $todayLearningAgendas->count(),
            'total_counseling' => $todayCounselingSessions->count(),
        ];
    }

    /**
     * Ringkasan & Progres Ibadah Bersama (Dhuha, Dzuhur/Jum'at, Keputrian) & Tahfidz Al-Qur'an Juz 30
     * Barometer berfokus pada jumlah siswa (Hadir, Sakit, Izin, Alpa, Udzur)
     */
    public function getWorshipTahfidzDashboardData(?int $classId = null, ?int $studentId = null): array
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();

        // Target Populasi Siswa
        $baseStudentQuery = Student::where('is_active', true);
        if ($studentId) {
            $baseStudentQuery->where('id', $studentId);
        } elseif ($classId) {
            $baseStudentQuery->where('class_id', $classId);
        }
        $targetTotalStudents = (clone $baseStudentQuery)->count();
        $targetFemaleStudents = (clone $baseStudentQuery)->where('gender', 'P')->count();

        // 1. Shalat Dhuha Bersama
        $dhuhaQuery = WorshipAttendance::where('activity_type', WorshipAttendance::ACTIVITY_DHUHA);
        if ($studentId) {
            $dhuhaQuery->where('student_id', $studentId);
        } elseif ($classId) {
            $dhuhaQuery->where('class_id', $classId);
        }

        $dhuhaToday = (clone $dhuhaQuery)->whereDate('date', $today)->get();
        $dhuhaTodayHadir = $dhuhaToday->whereIn('status', ['HADIR', 'TERLAMBAT'])->count();
        $dhuhaTodaySakit = $dhuhaToday->where('status', 'SAKIT')->count();
        $dhuhaTodayIzin = $dhuhaToday->where('status', 'IZIN')->count();
        $dhuhaTodayAlpa = $dhuhaToday->where('status', 'ALPA')->count();
        $dhuhaTodayUdzur = $dhuhaToday->whereIn('status', ['UDZUR', 'HALANGAN'])->count();
        $dhuhaRecordedToday = $dhuhaToday->pluck('student_id')->unique()->count();
        $dhuhaBelumAbsenToday = max(0, $targetTotalStudents - $dhuhaRecordedToday);

        $dhuhaTotalAll = (clone $dhuhaQuery)->count();
        $dhuhaHadirAll = (clone $dhuhaQuery)->whereIn('status', ['HADIR', 'TERLAMBAT'])->count();
        $dhuhaRate = $targetTotalStudents > 0
            ? round(($dhuhaTodayHadir / $targetTotalStudents) * 100, 1)
            : ($dhuhaTotalAll > 0 ? round(($dhuhaHadirAll / $dhuhaTotalAll) * 100, 1) : 0.0);

        // 2. Shalat Dzuhur / Jum'at Berjamaah
        $dzuhurQuery = WorshipAttendance::where('activity_type', WorshipAttendance::ACTIVITY_DZUHUR_JUMAT);
        if ($studentId) {
            $dzuhurQuery->where('student_id', $studentId);
        } elseif ($classId) {
            $dzuhurQuery->where('class_id', $classId);
        }

        $dzuhurToday = (clone $dzuhurQuery)->whereDate('date', $today)->get();
        $dzuhurTodayHadir = $dzuhurToday->whereIn('status', ['HADIR', 'TERLAMBAT'])->count();
        $dzuhurTodaySakit = $dzuhurToday->where('status', 'SAKIT')->count();
        $dzuhurTodayIzin = $dzuhurToday->where('status', 'IZIN')->count();
        $dzuhurTodayAlpa = $dzuhurToday->where('status', 'ALPA')->count();
        $dzuhurTodayUdzur = $dzuhurToday->whereIn('status', ['UDZUR', 'HALANGAN'])->count();
        $dzuhurRecordedToday = $dzuhurToday->pluck('student_id')->unique()->count();
        $dzuhurBelumAbsenToday = max(0, $targetTotalStudents - $dzuhurRecordedToday);

        $dzuhurTotalAll = (clone $dzuhurQuery)->count();
        $dzuhurHadirAll = (clone $dzuhurQuery)->whereIn('status', ['HADIR', 'TERLAMBAT'])->count();
        $dzuhurRate = $targetTotalStudents > 0
            ? round(($dzuhurTodayHadir / $targetTotalStudents) * 100, 1)
            : ($dzuhurTotalAll > 0 ? round(($dzuhurHadirAll / $dzuhurTotalAll) * 100, 1) : 0.0);

        // 3. Kegiatan Keputrian (Hari Jum'at)
        $keputrianQuery = WorshipAttendance::where('activity_type', WorshipAttendance::ACTIVITY_KEPUTRIAN);
        if ($studentId) {
            $keputrianQuery->where('student_id', $studentId);
        } elseif ($classId) {
            $keputrianQuery->where('class_id', $classId);
        }

        $keputrianToday = (clone $keputrianQuery)->whereDate('date', $today)->get();
        $keputrianTodayHadir = $keputrianToday->whereIn('status', ['HADIR', 'TERLAMBAT'])->count();
        $keputrianTodaySakit = $keputrianToday->where('status', 'SAKIT')->count();
        $keputrianTodayIzin = $keputrianToday->where('status', 'IZIN')->count();
        $keputrianTodayAlpa = $keputrianToday->where('status', 'ALPA')->count();
        $keputrianTodayUdzur = $keputrianToday->whereIn('status', ['UDZUR', 'HALANGAN'])->count();
        $keputrianRecordedToday = $keputrianToday->pluck('student_id')->unique()->count();
        $keputrianBelumAbsenToday = max(0, $targetFemaleStudents - $keputrianRecordedToday);

        $keputrianTotalAll = (clone $keputrianQuery)->count();
        $keputrianHadirAll = (clone $keputrianQuery)->whereIn('status', ['HADIR', 'TERLAMBAT'])->count();
        $keputrianRate = $targetFemaleStudents > 0
            ? round(($keputrianTodayHadir / $targetFemaleStudents) * 100, 1)
            : ($keputrianTotalAll > 0 ? round(($keputrianHadirAll / $keputrianTotalAll) * 100, 1) : 0.0);

        // 4. Presensi Ekstrakurikuler
        $extraQuery = ExtracurricularAttendance::query();
        if ($studentId) {
            $extraQuery->where('student_id', $studentId);
        } elseif ($classId) {
            $extraQuery->where('class_id', $classId);
        }

        $extraToday = (clone $extraQuery)->whereDate('date', $today)->get();
        $extraTodayHadir = $extraToday->whereIn('status', ['HADIR', 'TERLAMBAT'])->count();
        $extraTodaySakit = $extraToday->where('status', 'SAKIT')->count();
        $extraTodayIzin = $extraToday->where('status', 'IZIN')->count();
        $extraTodayAlpa = $extraToday->where('status', 'ALPA')->count();
        $extraTotalAll = (clone $extraQuery)->count();
        $extraHadirAll = (clone $extraQuery)->whereIn('status', ['HADIR', 'TERLAMBAT'])->count();
        $extraRate = $targetTotalStudents > 0
            ? round(($extraTodayHadir / $targetTotalStudents) * 100, 1)
            : ($extraTotalAll > 0 ? round(($extraHadirAll / $extraTotalAll) * 100, 1) : 0.0);

        // 5. Tahfidz Al-Qur'an Juz 30
        $tahfidzQuery = QuranTahfidzRecord::query();
        if ($studentId) {
            $tahfidzQuery->where('student_id', $studentId);
        } elseif ($classId) {
            $tahfidzQuery->where('class_id', $classId);
        }

        $totalTahfidzDeposits = (clone $tahfidzQuery)->count();
        $lulusTahfidzDeposits = (clone $tahfidzQuery)->where('overall_grade', 'Lulus')->count();
        $recentTahfidz = (clone $tahfidzQuery)->with(['student.schoolClass'])->orderByDesc('deposit_date')->orderByDesc('deposit_time')->take(5)->get();

        $targetGrade = null;
        $targetSurahsCount = 37;
        if ($studentId) {
            $studentModel = Student::with('schoolClass')->find($studentId);
            $targetGrade = $studentModel?->getNormalizedGrade() ?: 'X';
            $tahfidzAnalysis = $studentModel
                ? QuranTahfidzRecord::getStudentJuz30Analysis($studentModel, $targetGrade)
                : null;
            $targetSurahsCount = $tahfidzAnalysis['total_surahs'] ?? (count(QuranTahfidzRecord::getSurahsByGrade($targetGrade)) ?: 37);
            $completedSurahsCount = $tahfidzAnalysis['total_completed_surahs'] ?? 0;
            $tahfidzProgressPct = $tahfidzAnalysis['overall_percentage'] ?? 0.0;
            $latestDeposit = (clone $tahfidzQuery)->orderByDesc('deposit_date')->first();
            $studentsWithDepositCount = 1;
            $studentsWithoutDepositCount = 0;
            $passRatePct = $totalTahfidzDeposits > 0 ? round(($lulusTahfidzDeposits / $totalTahfidzDeposits) * 100, 1) : 0.0;
        } else {
            // Hitung partisipasi riil siswa dari seluruh target populasi siswa
            $studentsWithDepositCount = (clone $tahfidzQuery)->distinct('student_id')->count('student_id');
            $studentsWithoutDepositCount = max(0, $targetTotalStudents - $studentsWithDepositCount);

            // Persentase partisipasi siswa riil yang sudah menyetor hafalan
            $tahfidzProgressPct = $targetTotalStudents > 0
                ? round(($studentsWithDepositCount / $targetTotalStudents) * 100, 1)
                : 0.0;

            // Tingkat kelulusan sesi setoran (dari entri setoran yang sudah masuk)
            $passRatePct = $totalTahfidzDeposits > 0
                ? round(($lulusTahfidzDeposits / $totalTahfidzDeposits) * 100, 1)
                : 0.0;

            $completedSurahsCount = $lulusTahfidzDeposits;
            $latestDeposit = (clone $tahfidzQuery)->orderByDesc('deposit_date')->orderByDesc('deposit_time')->first();
        }

        return [
            'dzuhur' => [
                'today_hadir' => $dzuhurTodayHadir,
                'today_sakit' => $dzuhurTodaySakit,
                'today_izin' => $dzuhurTodayIzin,
                'today_alpa' => $dzuhurTodayAlpa,
                'today_udzur' => $dzuhurTodayUdzur,
                'today_total_target' => $targetTotalStudents,
                'today_recorded' => $dzuhurRecordedToday,
                'today_belum_absen' => $dzuhurBelumAbsenToday,
                'today_total' => $dzuhurRecordedToday,
                'today_record' => $studentId ? $dzuhurToday->first() : null,
                'total_records' => $targetTotalStudents,
                'hadir_records' => $dzuhurTodayHadir,
                'rate' => $dzuhurRate,
            ],
            'dhuha' => [
                'today_hadir' => $dhuhaTodayHadir,
                'today_sakit' => $dhuhaTodaySakit,
                'today_izin' => $dhuhaTodayIzin,
                'today_alpa' => $dhuhaTodayAlpa,
                'today_udzur' => $dhuhaTodayUdzur,
                'today_total_target' => $targetTotalStudents,
                'today_recorded' => $dhuhaRecordedToday,
                'today_belum_absen' => $dhuhaBelumAbsenToday,
                'today_total' => $dhuhaRecordedToday,
                'today_record' => $studentId ? $dhuhaToday->first() : null,
                'total_records' => $targetTotalStudents,
                'hadir_records' => $dhuhaTodayHadir,
                'rate' => $dhuhaRate,
            ],
            'keputrian' => [
                'today_hadir' => $keputrianTodayHadir,
                'today_sakit' => $keputrianTodaySakit,
                'today_izin' => $keputrianTodayIzin,
                'today_alpa' => $keputrianTodayAlpa,
                'today_udzur' => $keputrianTodayUdzur,
                'today_total_target' => $targetFemaleStudents,
                'today_recorded' => $keputrianRecordedToday,
                'today_belum_absen' => $keputrianBelumAbsenToday,
                'today_total' => $keputrianRecordedToday,
                'today_record' => $studentId ? $keputrianToday->first() : null,
                'total_records' => $targetFemaleStudents,
                'hadir_records' => $keputrianTodayHadir,
                'rate' => $keputrianRate,
            ],
            'extracurricular' => [
                'today_hadir' => $extraTodayHadir,
                'today_sakit' => $extraTodaySakit,
                'today_izin' => $extraTodayIzin,
                'today_alpa' => $extraTodayAlpa,
                'today_total' => $extraToday->count(),
                'today_record' => $studentId ? $extraToday->first() : null,
                'total_records' => $targetTotalStudents,
                'hadir_records' => $extraTodayHadir,
                'rate' => $extraRate,
            ],
            'tahfidz' => [
                'total_deposits' => $totalTahfidzDeposits,
                'lulus_deposits' => $lulusTahfidzDeposits,
                'students_with_deposit' => $studentsWithDepositCount,
                'students_without_deposit' => $studentsWithoutDepositCount,
                'target_total_students' => $targetTotalStudents,
                'pass_rate_pct' => $passRatePct,
                'completed_surahs_count' => $completedSurahsCount,
                'target_surahs_count' => $targetSurahsCount,
                'student_grade' => $targetGrade,
                'progress_pct' => $tahfidzProgressPct,
                'recent' => $recentTahfidz,
                'latest_deposit' => $latestDeposit,
            ],
        ];
    }

    /**
     * Ringkasan & Metrik Terpadu LMS Pembelajaran & Perpustakaan Digital untuk Dashboard
     */
    public function getLmsLibraryDashboardData(?User $user = null): array
    {
        $user = $user ?? Auth::user();
        $hasLms = false;
        $hasLibrary = false;

        try {
            $hasLms = Schema::hasTable('lms_course_classes') && Schema::hasTable('lms_materials') && Schema::hasTable('lms_assignments');
            $hasLibrary = Schema::hasTable('library_books') && Schema::hasTable('library_loans');
        } catch (\Throwable) {
            $hasLms = false;
            $hasLibrary = false;
        }

        $data = [
            'has_lms' => $hasLms,
            'has_library' => $hasLibrary,
            'lms' => [
                'total_courses' => 0,
                'total_materials' => 0,
                'total_assignments' => 0,
                'total_quizzes' => 0,
                'user_pending_assignments' => collect(),
                'user_upcoming_quizzes' => collect(),
                'teacher_pending_grading_count' => 0,
                'recent_materials' => collect(),
                'journals_month' => 0,
                'my_journals_month' => 0,
                'reflections_count' => 0,
                'reflections_avg' => 0.0,
                'my_reflections_count' => 0,
                'my_reflections_avg' => 0.0,
                'cbt_total' => 0,
                'cbt_active' => 0,
            ],
            'library' => [
                'total_books' => 0,
                'total_copies' => 0,
                'digital_books_count' => 0,
                'active_loans_count' => 0,
                'pending_loans_count' => 0,
                'today_visitors_count' => 0,
                'user_active_loans' => collect(),
                'recent_digital_books' => collect(),
            ],
        ];

        try {
            if ($hasLms) {
                $data['lms']['total_courses'] = CourseClass::where('is_active', true)->count();
                $data['lms']['total_materials'] = LmsMaterial::where('is_published', true)->count();
                $data['lms']['total_assignments'] = LmsAssignment::where('is_published', true)->count();
                $data['lms']['total_quizzes'] = LmsQuiz::where('is_published', true)->count();
                $data['lms']['recent_materials'] = LmsMaterial::with('courseClass.subject')
                    ->where('is_published', true)
                    ->orderByDesc('created_at')
                    ->take(3)
                    ->get();

                $monthStart = Carbon::today('Asia/Jakarta')->startOfMonth()->toDateString();
                $todayDate = Carbon::today('Asia/Jakarta')->toDateString();

                if (Schema::hasTable('teaching_journals')) {
                    $data['lms']['journals_month'] = TeachingJournal::whereDate('date', '>=', $monthStart)
                        ->whereDate('date', '<=', $todayDate)
                        ->count();
                    if ($user && $user->teacher) {
                        $data['lms']['my_journals_month'] = TeachingJournal::where('teacher_id', $user->teacher->id)
                            ->whereDate('date', '>=', $monthStart)
                            ->whereDate('date', '<=', $todayDate)
                            ->count();
                    }
                }

                if (Schema::hasTable('cbt_exams')) {
                    $data['lms']['cbt_total'] = CbtExam::count();
                    $data['lms']['cbt_active'] = CbtExam::whereIn('status', ['published', 'active'])->count();
                }

                if (Schema::hasTable('lms_course_teacher_reflections')) {
                    $allRef = LmsCourseTeacherReflection::all(['clarity_rating', 'interaction_rating', 'mastery_rating', 'feedback_rating']);
                    $data['lms']['reflections_count'] = $allRef->count();
                    if ($allRef->count() > 0) {
                        $data['lms']['reflections_avg'] = round((float) $allRef->avg(fn ($r) => $r->averageRating()), 1);
                    }
                    if ($user && $user->teacher) {
                        $myCourseIdsForRef = CourseClass::where('teacher_id', $user->teacher->id)->pluck('id');
                        $myRefs = LmsCourseTeacherReflection::whereIn('course_class_id', $myCourseIdsForRef)
                            ->get(['clarity_rating', 'interaction_rating', 'mastery_rating', 'feedback_rating']);
                        $data['lms']['my_reflections_count'] = $myRefs->count();
                        if ($myRefs->count() > 0) {
                            $data['lms']['my_reflections_avg'] = round((float) $myRefs->avg(fn ($r) => $r->averageRating()), 1);
                        }
                    }
                }

                if ($user && $user->hasRole('siswa') && ! $user->hasAnyRole(['guru', 'admin', 'super_admin', 'kepala_sekolah', 'wakasek_kurikulum']) && $user->student) {
                    $classId = $user->student->class_id;
                    $courseClassIds = CourseClass::where('class_id', $classId)->pluck('id');
                    $submittedAssignmentIds = LmsAssignmentSubmission::where('student_id', $user->student->id)->pluck('assignment_id');
                    $data['lms']['user_pending_assignments'] = LmsAssignment::with('courseClass.subject')
                        ->whereIn('course_class_id', $courseClassIds)
                        ->where('is_published', true)
                        ->whereNotIn('id', $submittedAssignmentIds)
                        ->where(function ($q) {
                            $q->whereNull('due_date')->orWhere('due_date', '>=', now());
                        })
                        ->orderBy('due_date')
                        ->take(3)
                        ->get();

                    $data['lms']['user_upcoming_quizzes'] = LmsQuiz::with('courseClass.subject')
                        ->whereIn('course_class_id', $courseClassIds)
                        ->where('is_published', true)
                        ->orderByDesc('created_at')
                        ->take(3)
                        ->get();
                } elseif ($user && $user->hasAnyRole(['guru', 'wali_kelas', 'wakasek_kurikulum', 'kurikulum', 'admin', 'super_admin', 'kepala_sekolah'])) {
                    if ($user->teacher) {
                        $myCourseClassIds = CourseClass::where('teacher_id', $user->teacher->id)->pluck('id');
                        $myAssignmentIds = LmsAssignment::whereIn('course_class_id', $myCourseClassIds)->pluck('id');
                        $data['lms']['teacher_pending_grading_count'] = LmsAssignmentSubmission::whereIn('assignment_id', $myAssignmentIds)
                            ->where('status', 'DIKUMPULKAN')
                            ->count();
                    }
                }
            }

            if ($hasLibrary) {
                $data['library']['total_books'] = LibraryBook::where('is_active', true)->count();
                $data['library']['total_copies'] = (int) LibraryBook::where('is_active', true)->sum('total_copies');
                $data['library']['digital_books_count'] = 0;
                if (Schema::hasColumn('library_books', 'book_type')) {
                    $data['library']['digital_books_count'] = LibraryBook::where('is_active', true)
                        ->where(function ($q) {
                            $q->where('book_type', 'digital');
                            if (Schema::hasColumn('library_books', 'is_digital_flip')) {
                                $q->orWhere('is_digital_flip', true);
                            }
                            if (Schema::hasColumn('library_books', 'digital_file_path')) {
                                $q->orWhereNotNull('digital_file_path');
                            }
                        })->count();
                } elseif (Schema::hasColumn('library_books', 'is_digital_flip')) {
                    $data['library']['digital_books_count'] = LibraryBook::where('is_active', true)
                        ->where('is_digital_flip', true)
                        ->count();
                }
                $data['library']['active_loans_count'] = LibraryLoan::whereIn('status', ['DIPINJAM', 'TERLAMBAT'])->count();
                $data['library']['pending_loans_count'] = LibraryLoan::where('status', 'MENUNGGU')->count();

                if (Schema::hasTable('library_visitors')) {
                    $data['library']['today_visitors_count'] = LibraryVisitor::whereDate('visited_at', Carbon::today())->count();
                }

                $recentDigitalQ = LibraryBook::where('is_active', true);
                if (Schema::hasColumn('library_books', 'book_type') || Schema::hasColumn('library_books', 'is_digital_flip')) {
                    $recentDigitalQ->where(function ($q) {
                        if (Schema::hasColumn('library_books', 'book_type')) {
                            $q->where('book_type', 'digital');
                        }
                        if (Schema::hasColumn('library_books', 'is_digital_flip')) {
                            $q->orWhere('is_digital_flip', true);
                        }
                        if (Schema::hasColumn('library_books', 'digital_file_path')) {
                            $q->orWhereNotNull('digital_file_path');
                        }
                    });
                }
                $data['library']['recent_digital_books'] = $recentDigitalQ
                    ->orderByDesc('id')
                    ->take(4)
                    ->get();

                if ($user) {
                    $member = LibraryMember::where('user_id', $user->id)
                        ->orWhere('student_id', $user->student?->id ?? -1)
                        ->orWhere('teacher_id', $user->teacher?->id ?? -1)
                        ->first();
                    if ($member) {
                        $data['library']['user_active_loans'] = LibraryLoan::with('book')
                            ->where('member_id', $member->id)
                            ->whereIn('status', ['MENUNGGU', 'DISETUJUI', 'DIPINJAM', 'TERLAMBAT'])
                            ->orderByDesc('id')
                            ->take(3)
                            ->get();
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Dashboard LMS/Library data error: '.$e->getMessage());
        }

        return $data;
    }

    /**
     * Ringkasan fitur terbaru SIS-SMA1LE untuk seluruh peran tunggal maupun multi-peran:
     * Tadarus Al-Qur'an, Jurnal Mengajar LMS GPS, Refleksi Siswa atas Guru, CBT, E-Voting, Konten Web, dan TU/Sarpras.
     *
     * @return array<string, mixed>
     */
    protected function getSisma1leFeatureSummary(?User $user = null, ?int $classId = null, ?Student $focusStudent = null): array
    {
        $user = $user ?? Auth::user();
        $today = Carbon::today('Asia/Jakarta');
        $todayDate = $today->toDateString();
        $monthStart = $today->copy()->startOfMonth()->toDateString();

        $tadarusTargetUserId = $focusStudent?->user_id ?? $user?->id;

        $tadarus = [
            'personal_today_ayahs' => 0,
            'personal_month_ayahs' => 0,
            'personal_month_sessions' => 0,
            'personal_recent' => collect(),
            'school_today_ayahs' => 0,
            'school_today_sessions' => 0,
            'school_month_ayahs' => 0,
            'school_month_sessions' => 0,
            'siswa_today_ayahs' => 0,
            'siswa_month_ayahs' => 0,
            'flagged_count' => 0,
            'class_today_students' => 0,
            'class_month_ayahs' => 0,
            'group_counts' => [],
        ];

        if (Schema::hasTable('quran_tadarus_logs')) {
            $validStatuses = QuranTadarusLog::countedStatuses();

            $tadarus['school_today_sessions'] = QuranTadarusLog::whereDate('reading_date', $todayDate)
                ->whereIn('verification_status', $validStatuses)
                ->count();
            $tadarus['school_today_ayahs'] = (int) QuranTadarusLog::whereDate('reading_date', $todayDate)
                ->whereIn('verification_status', $validStatuses)
                ->sum('total_ayahs');
            $tadarus['school_month_sessions'] = QuranTadarusLog::whereDate('reading_date', '>=', $monthStart)
                ->whereDate('reading_date', '<=', $todayDate)
                ->whereIn('verification_status', $validStatuses)
                ->count();
            $tadarus['school_month_ayahs'] = (int) QuranTadarusLog::whereDate('reading_date', '>=', $monthStart)
                ->whereDate('reading_date', '<=', $todayDate)
                ->whereIn('verification_status', $validStatuses)
                ->sum('total_ayahs');
            $tadarus['siswa_today_ayahs'] = (int) QuranTadarusLog::where('participant_group', QuranTadarusLog::GROUP_SISWA)
                ->whereDate('reading_date', $todayDate)
                ->whereIn('verification_status', $validStatuses)
                ->sum('total_ayahs');
            $tadarus['siswa_month_ayahs'] = (int) QuranTadarusLog::where('participant_group', QuranTadarusLog::GROUP_SISWA)
                ->whereDate('reading_date', '>=', $monthStart)
                ->whereDate('reading_date', '<=', $todayDate)
                ->whereIn('verification_status', $validStatuses)
                ->sum('total_ayahs');
            $tadarus['flagged_count'] = QuranTadarusLog::whereIn('verification_status', [
                QuranTadarusLog::STATUS_FLAGGED,
                QuranTadarusLog::STATUS_PENDING_MANUAL,
            ])->count();

            foreach (QuranTadarusLog::participantGroupLabels() as $groupKey => $groupLabel) {
                $tadarus['group_counts'][] = [
                    'key' => $groupKey,
                    'label' => $groupLabel,
                    'sessions' => QuranTadarusLog::where('participant_group', $groupKey)
                        ->whereDate('reading_date', '>=', $monthStart)
                        ->whereDate('reading_date', '<=', $todayDate)
                        ->whereIn('verification_status', $validStatuses)
                        ->count(),
                    'ayahs' => (int) QuranTadarusLog::where('participant_group', $groupKey)
                        ->whereDate('reading_date', '>=', $monthStart)
                        ->whereDate('reading_date', '<=', $todayDate)
                        ->whereIn('verification_status', $validStatuses)
                        ->sum('total_ayahs'),
                ];
            }

            if ($tadarusTargetUserId) {
                $tadarus['personal_today_ayahs'] = (int) QuranTadarusLog::where('user_id', $tadarusTargetUserId)
                    ->whereDate('reading_date', $todayDate)
                    ->whereIn('verification_status', $validStatuses)
                    ->sum('total_ayahs');
                $tadarus['personal_month_ayahs'] = (int) QuranTadarusLog::where('user_id', $tadarusTargetUserId)
                    ->whereDate('reading_date', '>=', $monthStart)
                    ->whereDate('reading_date', '<=', $todayDate)
                    ->whereIn('verification_status', $validStatuses)
                    ->sum('total_ayahs');
                $tadarus['personal_month_sessions'] = QuranTadarusLog::where('user_id', $tadarusTargetUserId)
                    ->whereDate('reading_date', '>=', $monthStart)
                    ->whereDate('reading_date', '<=', $todayDate)
                    ->whereIn('verification_status', $validStatuses)
                    ->count();
                $tadarus['personal_recent'] = QuranTadarusLog::where('user_id', $tadarusTargetUserId)
                    ->orderByDesc('reading_date')
                    ->orderByDesc('id')
                    ->take(5)
                    ->get();
            }

            if ($classId) {
                $tadarus['class_today_students'] = QuranTadarusLog::where('school_class_id', $classId)
                    ->whereDate('reading_date', $todayDate)
                    ->whereIn('verification_status', $validStatuses)
                    ->distinct('user_id')
                    ->count('user_id');
                $tadarus['class_month_ayahs'] = (int) QuranTadarusLog::where('school_class_id', $classId)
                    ->whereDate('reading_date', '>=', $monthStart)
                    ->whereDate('reading_date', '<=', $todayDate)
                    ->whereIn('verification_status', $validStatuses)
                    ->sum('total_ayahs');
            }
        }

        $hasJournalLat = Schema::hasTable('teaching_journals') && Schema::hasColumn('teaching_journals', 'latitude');
        $reflectionsCount = 0;
        $reflectionsAvg = 0.0;
        $myReflectionsCount = 0;
        $myReflectionsAvg = 0.0;
        $mySubmittedReflections = 0;

        if (Schema::hasTable('lms_course_teacher_reflections')) {
            $allRefs = LmsCourseTeacherReflection::all(['clarity_rating', 'interaction_rating', 'mastery_rating', 'feedback_rating']);
            $reflectionsCount = $allRefs->count();
            if ($reflectionsCount > 0) {
                $reflectionsAvg = round((float) $allRefs->avg(fn ($r) => $r->averageRating()), 1);
            }
            if ($user?->teacher) {
                $myCourseIds = CourseClass::where('teacher_id', $user->teacher->id)->pluck('id');
                $myRefs = LmsCourseTeacherReflection::whereIn('course_class_id', $myCourseIds)
                    ->get(['clarity_rating', 'interaction_rating', 'mastery_rating', 'feedback_rating']);
                $myReflectionsCount = $myRefs->count();
                if ($myReflectionsCount > 0) {
                    $myReflectionsAvg = round((float) $myRefs->avg(fn ($r) => $r->averageRating()), 1);
                }
            }
            if ($user?->student) {
                $mySubmittedReflections = LmsCourseTeacherReflection::where('student_id', $user->student->id)->count();
            }
        }

        $lms = [
            'journals_today' => Schema::hasTable('teaching_journals') ? TeachingJournal::whereDate('date', $todayDate)->count() : 0,
            'journals_month' => Schema::hasTable('teaching_journals')
                ? TeachingJournal::whereDate('date', '>=', $monthStart)->whereDate('date', '<=', $todayDate)->count()
                : 0,
            'journals_verified' => Schema::hasTable('teaching_journals')
                ? TeachingJournal::whereDate('date', '>=', $monthStart)->whereDate('date', '<=', $todayDate)->where('is_verified_by_kurikulum', true)->count()
                : 0,
            'journals_gps' => $hasJournalLat ? TeachingJournal::whereDate('date', '>=', $monthStart)->whereNotNull('latitude')->count() : 0,
            'my_journals_month' => ($user?->teacher && Schema::hasTable('teaching_journals'))
                ? TeachingJournal::where('teacher_id', $user->teacher->id)->whereDate('date', '>=', $monthStart)->whereDate('date', '<=', $todayDate)->count()
                : 0,
            'reflections_count' => $reflectionsCount,
            'reflections_avg' => $reflectionsAvg,
            'my_reflections_count' => $myReflectionsCount,
            'my_reflections_avg' => $myReflectionsAvg,
            'my_submitted_reflections' => $mySubmittedReflections,
            'cbt_total' => Schema::hasTable('cbt_exams') ? CbtExam::count() : 0,
            'cbt_active' => Schema::hasTable('cbt_exams') ? CbtExam::whereIn('status', ['published', 'active'])->count() : 0,
            'rapor_scores_count' => Schema::hasTable('kurnas_course_scores') ? KurnasCourseScore::count() : 0,
        ];

        $websiteTabs = $user ? $user->allowedWebsiteContentTabs() : [];
        $websiteScopeLabel = match (true) {
            count($websiteTabs) >= 9 => 'Kendali Penuh (9 Fitur)',
            in_array('agendas', $websiteTabs, true) => 'Berita & Agenda',
            in_array('news', $websiteTabs, true) => 'Berita Sekolah',
            default => 'Tidak Ada Akses',
        };

        $modules = [
            'active_elections' => Schema::hasTable('elections') ? Election::where('status', Election::STATUS_ACTIVE)->count() : 0,
            'total_elections' => Schema::hasTable('elections') ? Election::count() : 0,
            'scholarships_total' => Schema::hasTable('student_scholarships') ? StudentScholarship::count() : 0,
            'guests_today' => Schema::hasTable('guests') ? Guest::whereDate('created_at', $todayDate)->count() : 0,
            'guests_month' => Schema::hasTable('guests') ? Guest::whereDate('created_at', '>=', $monthStart)->count() : 0,
            'pending_complaints' => class_exists(Complaint::class) ? Complaint::countPendingSafe() : 0,
            'assets_total' => Schema::hasTable('assets') ? Asset::count() : 0,
            'assets_good' => Schema::hasTable('assets') ? Asset::where('condition', 'Baik')->count() : 0,
            'incoming_month' => Schema::hasTable('incoming_letters') ? IncomingLetter::whereDate('received_date', '>=', $monthStart)->count() : 0,
            'dispositions_pending' => Schema::hasTable('dispositions') ? Disposition::whereNull('completed_at')->count() : 0,
            'leaves_pending' => Schema::hasTable('employee_leaves') ? EmployeeLeave::where('status', 'pending')->count() : 0,
            'budgets_approved' => Schema::hasTable('budgets') ? Budget::where('is_approved', true)->count() : 0,
            'cash_verified' => Schema::hasTable('cash_transactions') ? CashTransaction::where('is_verified', true)->count() : 0,
            'website_tabs' => $websiteTabs,
            'website_scope_label' => $websiteScopeLabel,
        ];

        return compact('tadarus', 'lms', 'modules');
    }
}
