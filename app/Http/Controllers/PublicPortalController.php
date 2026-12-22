<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\BkCounselingSession;
use App\Models\BkHomeVisit;
use App\Models\BkParentCall;
use App\Models\BkPsychologicalTestResult;
use App\Models\CbtSession;
use App\Models\ClassLearningAgenda;
use App\Models\CourseClass;
use App\Models\CurriculumTimetable;
use App\Models\CurriculumTimetableEntry;
use App\Models\EarlyLeaveRequest;
use App\Models\Election;
use App\Models\ElectionParticipation;
use App\Models\ExtracurricularAttendance;
use App\Models\Habit;
use App\Models\HabitDailyLog;
use App\Models\KurnasCocurricularScore;
use App\Models\KurnasCourseScore;
use App\Models\KurnasExtracurricularScore;
use App\Models\KurnasHomeroomRecord;
use App\Models\KurnasSetting;
use App\Models\KurnasTranscript;
use App\Models\LibraryLoan;
use App\Models\LibraryVisitor;
use App\Models\LmsAssignment;
use App\Models\LmsAssignmentSubmission;
use App\Models\LmsCourseTeacherReflection;
use App\Models\LmsMaterialRead;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAttempt;
use App\Models\LmsSubjectAttendanceLog;
use App\Models\QuranTadarusLog;
use App\Models\QuranTahfidzRecord;
use App\Models\RemediationEnrichmentPlan;
use App\Models\SchoolExitPermit;
use App\Models\SchoolIdentity;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\WorshipAttendance;
use App\Services\AiStudentAnalysisService;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PublicPortalController extends Controller
{
    public function __construct(
        protected AiStudentAnalysisService $aiService
    ) {}

    /**
     * Resolusi URL Logo Sekolah dari Master Data Logo & KOP Surat (SchoolSetting / SchoolIdentity).
     */
    private function resolveSchoolLogoUrl(?string $preferredLogoPath = null, ?SchoolIdentity $identity = null): ?string
    {
        $identity ??= SchoolIdentity::current();
        $candidate = $preferredLogoPath ?: (SchoolSetting::get('school_logo') ?: $identity->logo_path);

        if (! empty($candidate)) {
            $cleanPath = ltrim((string) $candidate, '/');
            if (Storage::disk('public')->exists($cleanPath) || file_exists(public_path('storage/'.$cleanPath))) {
                return asset('storage/'.$cleanPath);
            }
            if (str_starts_with((string) $candidate, 'http://') || str_starts_with((string) $candidate, 'https://')) {
                return (string) $candidate;
            }
            if (file_exists(public_path($cleanPath))) {
                return asset($cleanPath);
            }
        }

        if ($identity->logo_url) {
            return $identity->logo_url;
        }

        if (file_exists(public_path('images/logo.png'))) {
            return asset('images/logo.png');
        }

        return null;
    }

    /**
     * Portal Gateway: Akses Portal Terpadu SIS-SMA1LE
     */
    public function portalSelection(): View
    {
        $identity = SchoolIdentity::current();
        $schoolName = SchoolSetting::get('school_name', $identity->name ?: 'SMAN 1 Lengkong');
        $appName = SchoolSetting::get('app_name', 'SIS-SMA1LE');
        $appLogo = SchoolSetting::get('school_logo') ?: ($identity->logo_path ?: SchoolSetting::get('app_logo'));
        $appLogoUrl = $this->resolveSchoolLogoUrl($appLogo, $identity);

        return view('portal.select', compact('schoolName', 'appName', 'appLogoUrl'));
    }

    /**
     * Portal Orang Tua Publik (Tanpa Login, Berbasis NISN Siswa)
     */
    public function index(Request $request): View
    {
        $nisn = trim((string) $request->input('nisn', $request->query('nisn', '')));
        $student = null;
        $todayAttendance = null;
        $recentAttendances = collect();
        $attendanceStats = [
            'hadir' => 0,
            'terlambat' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alpa' => 0,
        ];
        $attendanceRate = 0.0;
        $punctualityRate = 0.0;
        $habits = collect();
        $todayHabitLogs = collect();
        $achievements = collect();
        $violations = collect();
        $guidanceRecords = collect();
        $errorMessage = null;

        $isFemale = false;
        $hasExtracurriculars = false;
        $extraStats = [
            'total' => 0,
            'hadir' => 0,
            'terlambat' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alpa' => 0,
            'rate' => 0.0,
        ];
        $periodExtraAttendances = collect();
        $targetGrade = 'X';
        $gradeSurahs = QuranTahfidzRecord::getSurahsByGrade('X');
        $targetSurahsCount = count($gradeSurahs);
        $completedSurahsCount = 0;
        $tahfidzProgressPct = 0.0;
        $gradeSurahsWithStatus = collect();
        $allStudentTahfidzRecords = collect();
        $tadarusLogs = collect();
        $tadarusStatusLabels = QuranTadarusLog::verificationStatusLabels();
        $tadarusStats = [
            'today_ayahs' => 0,
            'today_done' => false,
            'period_sessions' => 0,
            'period_ayahs' => 0,
            'total_sessions' => 0,
            'total_ayahs' => 0,
            'active_days' => 0,
            'distinct_surahs' => 0,
            'pending_or_flagged' => 0,
            'latest_log' => null,
        ];

        $overallRank = 1;
        $totalStudentsCount = 0;
        $classRank = 1;
        $classStudentsCount = 0;
        $aiAnalysis = null;
        $worshipTahfidzSummary = null;

        // Default Filter & Variabel Rekapitulasi Presensi Periode
        $now = Carbon::now('Asia/Jakarta');
        $attPeriod = (string) $request->input('att_period', 'monthly');
        if (! in_array($attPeriod, ['daily', 'weekly', 'monthly', 'custom'], true)) {
            $attPeriod = 'monthly';
        }
        $attDate = $request->input('att_date', $now->toDateString());
        $attWeekDate = $request->input('att_week_date', $now->toDateString());
        $attMonth = (int) $request->input('att_month', $now->month);
        $attYear = (int) $request->input('att_year', $now->year);
        $attStartDate = $request->input('att_start_date', $now->copy()->subDays(14)->toDateString());
        $attEndDate = $request->input('att_end_date', $now->toDateString());
        $startDate = $now->copy()->startOfMonth()->toDateString();
        $endDate = $now->copy()->endOfMonth()->toDateString();
        $periodLabel = 'Bulanan: '.$now->translatedFormat('F Y');
        $periodAttendances = collect();
        $attStats = [
            'total' => 0,
            'hadir' => 0,
            'terlambat' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alpa' => 0,
            'pulang_cepat' => 0,
            'rate' => 0.0,
        ];
        $worshipStats = [
            'dhuha' => ['total' => 0, 'hadir' => 0, 'rate' => 0.0, 'records' => collect()],
            'dzuhur' => ['total' => 0, 'hadir' => 0, 'rate' => 0.0, 'records' => collect()],
            'keputrian' => ['total' => 0, 'hadir' => 0, 'rate' => 0.0, 'records' => collect()],
            'tahfidz' => [
                'period_count' => 0,
                'completed_surahs_count' => 0,
                'target_surahs_count' => 37,
                'progress_pct' => 0.0,
                'student_grade' => 'X',
                'records' => collect(),
            ],
            'all_worship_records' => collect(),
        ];

        $schoolIdentity = SchoolIdentity::current();
        $schoolSetting = $schoolIdentity;
        $schoolName = SchoolSetting::get('school_name', $schoolIdentity->name ?: config('app.name', 'SMA Negeri 1 Lengkong'));
        $portalLogoUrl = $this->resolveSchoolLogoUrl(null, $schoolIdentity);
        $kurnasSetting = Schema::hasTable('kurnas_settings')
            ? (KurnasSetting::where('is_active', true)->first() ?? KurnasSetting::latest('id')->first())
            : null;
        $isKurnasPublishedToStudents = $kurnasSetting ? (bool) $kurnasSetting->is_published_to_students : true;
        $activeTab = (string) $request->input('tab', 'attendance');
        $allowedTabs = [
            'attendance', 'permits', 'habits', 'lms', 'kurnas', 'schedule',
            'worship', 'tadarus', 'achievements', 'violations', 'counseling',
            'library', 'extracurricular',
        ];
        if (! in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'attendance';
        }
        if ($activeTab === 'kurnas' && ! $isKurnasPublishedToStudents && ! $request->filled('tab')) {
            $activeTab = 'attendance';
        }

        // Default Variabel Tambahan SIS-SMA1LE Terbaru
        $earlyLeaveRequests = collect();
        $schoolExitPermits = collect();
        $todayEarlyLeaves = collect();
        $todayExitPermits = collect();
        $lmsAssignments = collect();
        $lmsQuizzes = collect();
        $lmsStats = [
            'total_assignments' => 0,
            'submitted' => 0,
            'pending' => 0,
            'graded' => 0,
            'avg_score' => null,
            'quiz_count' => 0,
            'quiz_completed' => 0,
            'subject_attendance_count' => 0,
            'subject_present_count' => 0,
            'material_reads_count' => 0,
            'reflections_count' => 0,
        ];
        $lmsAttendanceLogs = collect();
        $lmsMaterialReadsCount = 0;
        $lmsReflections = collect();
        $cbtSessions = collect();
        $remediationPlans = collect();
        $bkParentCalls = collect();
        $bkHomeVisits = collect();
        $extraKurnasScores = collect();
        $kurnasTranscript = null;
        $activeTimetable = null;
        $masterTimetablePeriods = collect();
        $masterTimetableEntries = collect();
        $todayIndonesianDay = 'Senin';
        $activeElections = collect();
        $libraryVisits = collect();
        $libraryVisitsCount = 0;
        $libraryActiveLoansCount = 0;
        $libraryOverdueCount = 0;
        $scholarships = collect();
        $parentAlerts = [];

        if (! empty($nisn)) {
            $student = Student::with([
                'schoolClass.homeroomTeacher',
                'academicYear',
                'extracurriculars.teacher',
                'scholarships',
            ])
                ->where('nisn', $nisn)
                ->first();

            if ($student) {
                app(AttendanceService::class)->ensureDailyAttendanceRecords();
                $today = Carbon::today('Asia/Jakarta')->toDateString();

                // Hitung Rentang Tanggal Rekapitulasi Presensi Periode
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

                // Query Rekapitulasi Presensi Kehadiran Siswa
                $periodAttendances = Attendance::where('student_id', $student->id)
                    ->whereDate('date', '>=', $startDate)
                    ->whereDate('date', '<=', $endDate)
                    ->orderByDesc('date')
                    ->orderByDesc('time')
                    ->get();

                $totalRecorded = $periodAttendances->count();
                $totalHadir = $periodAttendances->where('status', 'HADIR')->count();
                $totalTerlambat = $periodAttendances->where('status', 'TERLAMBAT')->count();
                $totalIzin = $periodAttendances->where('status', 'IZIN')->count();
                $totalSakit = $periodAttendances->where('status', 'SAKIT')->count();
                $totalAlpa = $periodAttendances->where('status', 'ALPA')->count();
                $totalPulangCepat = $periodAttendances->where('is_early_leave', true)->count();
                $periodAttendanceRate = $totalRecorded > 0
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
                    'rate' => $periodAttendanceRate,
                ];

                // Rekapitulasi Ibadah & Tahfidz Periode Terpilih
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

                // Gender & Ekstrakurikuler Siswa
                $isFemale = in_array(strtoupper((string) $student->gender), ['P', 'PEREMPUAN', 'FEMALE'], true);
                $hasExtracurriculars = $student->extracurriculars->isNotEmpty();

                if ($hasExtracurriculars) {
                    $periodExtraAttendances = ExtracurricularAttendance::with(['extracurricular', 'recorder'])
                        ->where('student_id', $student->id)
                        ->whereDate('date', '>=', $startDate)
                        ->whereDate('date', '<=', $endDate)
                        ->orderByDesc('date')
                        ->orderByDesc('time')
                        ->get();

                    $extraTotal = $periodExtraAttendances->count();
                    $extraHadir = $periodExtraAttendances->where('status', 'HADIR')->count();
                    $extraTerlambat = $periodExtraAttendances->where('status', 'TERLAMBAT')->count();
                    $extraIzin = $periodExtraAttendances->where('status', 'IZIN')->count();
                    $extraSakit = $periodExtraAttendances->where('status', 'SAKIT')->count();
                    $extraAlpa = $periodExtraAttendances->where('status', 'ALPA')->count();
                    $extraRate = $extraTotal > 0 ? round((($extraHadir + $extraTerlambat) / $extraTotal) * 100, 1) : 0.0;

                    $extraStats = [
                        'total' => $extraTotal,
                        'hadir' => $extraHadir,
                        'terlambat' => $extraTerlambat,
                        'izin' => $extraIzin,
                        'sakit' => $extraSakit,
                        'alpa' => $extraAlpa,
                        'rate' => $extraRate,
                    ];
                }

                $periodTahfidzRecords = QuranTahfidzRecord::where('student_id', $student->id)
                    ->whereDate('deposit_date', '>=', $startDate)
                    ->whereDate('deposit_date', '<=', $endDate)
                    ->orderByDesc('deposit_date')
                    ->orderByDesc('deposit_time')
                    ->get();

                $targetGrade = $student->getNormalizedGrade() ?: 'X';
                $gradeSurahs = QuranTahfidzRecord::getSurahsByGrade($targetGrade);
                $targetSurahsCount = count($gradeSurahs) ?: 37;

                $allStudentTahfidzRecords = QuranTahfidzRecord::where('student_id', $student->id)
                    ->with('examiner')
                    ->orderByDesc('deposit_date')
                    ->orderByDesc('deposit_time')
                    ->get();

                $passedSurahsMap = $allStudentTahfidzRecords->where('overall_grade', 'Lulus')->keyBy('surah_number');
                $latestSurahsMap = $allStudentTahfidzRecords->keyBy('surah_number');

                $completedSurahsCount = $passedSurahsMap->filter(function ($rec, $num) use ($gradeSurahs) {
                    return isset($gradeSurahs[$num]);
                })->count();

                $tahfidzProgressPct = $targetSurahsCount > 0 ? round(($completedSurahsCount / $targetSurahsCount) * 100, 1) : 0.0;

                $gradeSurahsWithStatus = collect($gradeSurahs)->map(function ($s, $num) use ($passedSurahsMap, $latestSurahsMap) {
                    $passed = $passedSurahsMap->get($num);
                    $latest = $latestSurahsMap->get($num);
                    $activeRecord = $passed ?? $latest;

                    return [
                        'number' => $s['number'],
                        'name' => $s['name'],
                        'total_ayah' => $s['total_ayah'],
                        'meaning' => $s['meaning'],
                        'grade' => $s['grade'],
                        'grade_label' => $s['grade_label'] ?? ('Kelas '.$s['grade']),
                        'is_completed' => ! empty($passed),
                        'status' => $passed ? 'LULUS' : ($latest ? strtoupper($latest->overall_grade ?? 'MENGULANG') : 'BELUM_SETOR'),
                        'record' => $activeRecord,
                    ];
                })->values();

                $worshipStats = [
                    'dhuha' => [
                        'total' => $dhuhaTotal,
                        'hadir' => $dhuhaHadir,
                        'rate' => $dhuhaRate,
                        'records' => $dhuhaRecords,
                    ],
                    'dzuhur' => [
                        'total' => $dzuhurTotal,
                        'hadir' => $dzuhurHadir,
                        'rate' => $dzuhurRate,
                        'records' => $dzuhurRecords,
                    ],
                    'keputrian' => [
                        'total' => $keputrianTotal,
                        'hadir' => $keputrianHadir,
                        'rate' => $keputrianRate,
                        'records' => $keputrianRecords,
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

                $worshipTahfidzSummary = app(DashboardController::class)->getWorshipTahfidzDashboardData(null, $student->id);
                $today = Carbon::today('Asia/Jakarta')->toDateString();

                // Laporan Tadarus Al-Qur'an Siswa (Harian, Periode & Keseluruhan)
                if ($student->user_id && Schema::hasTable('quran_tadarus_logs')) {
                    $validTadarusStatuses = QuranTadarusLog::countedStatuses();
                    $allStudentTadarus = QuranTadarusLog::where('user_id', $student->user_id)
                        ->orderByDesc('reading_date')
                        ->orderByDesc('id')
                        ->get();

                    $tadarusLogs = $allStudentTadarus->take(30)->values();
                    $countedTadarus = $allStudentTadarus->whereIn('verification_status', $validTadarusStatuses);
                    $periodCountedTadarus = $countedTadarus->filter(function ($log) use ($startDate, $endDate) {
                        $dateStr = $log->reading_date?->toDateString();

                        return $dateStr !== null && $dateStr >= $startDate && $dateStr <= $endDate;
                    });
                    $todayTadarusAyahs = (int) $countedTadarus
                        ->filter(fn ($log) => $log->reading_date?->toDateString() === $today)
                        ->sum('total_ayahs');

                    $tadarusStats = [
                        'today_ayahs' => $todayTadarusAyahs,
                        'today_done' => $todayTadarusAyahs > 0,
                        'period_sessions' => $periodCountedTadarus->count(),
                        'period_ayahs' => (int) $periodCountedTadarus->sum('total_ayahs'),
                        'total_sessions' => $countedTadarus->count(),
                        'total_ayahs' => (int) $countedTadarus->sum('total_ayahs'),
                        'active_days' => $countedTadarus->pluck('reading_date')->filter()->map(fn ($d) => $d->toDateString())->unique()->count(),
                        'distinct_surahs' => $countedTadarus->pluck('surah_number')->unique()->count(),
                        'pending_or_flagged' => $allStudentTadarus->whereIn('verification_status', [
                            QuranTadarusLog::STATUS_PENDING_MANUAL,
                            QuranTadarusLog::STATUS_FLAGGED,
                        ])->count(),
                        'latest_log' => $countedTadarus->first() ?? $allStudentTadarus->first(),
                    ];
                }

                // Presensi Hari Ini
                $todayAttendance = Attendance::where('student_id', $student->id)
                    ->where('date', $today)
                    ->first();

                // Riwayat Presensi 30 Hari Terakhir
                $recentAttendances = Attendance::where('student_id', $student->id)
                    ->orderByDesc('date')
                    ->take(30)
                    ->get();

                // Statistik Kehadiran 30 Hari
                $hadirCount = $recentAttendances->where('status', 'HADIR')->count();
                $terlambatCount = $recentAttendances->where('status', 'TERLAMBAT')->count();
                $izinCount = $recentAttendances->where('status', 'IZIN')->count();
                $sakitCount = $recentAttendances->where('status', 'SAKIT')->count();
                $alpaCount = $recentAttendances->where('status', 'ALPA')->count();

                $attendanceStats = [
                    'hadir' => $hadirCount,
                    'terlambat' => $terlambatCount,
                    'izin' => $izinCount,
                    'sakit' => $sakitCount,
                    'alpa' => $alpaCount,
                ];

                $totalRecordedDays = $hadirCount + $terlambatCount + $izinCount + $sakitCount + $alpaCount;
                if ($totalRecordedDays > 0) {
                    $attendanceRate = round((($hadirCount + $terlambatCount) / $totalRecordedDays) * 100, 1);
                }
                if (($hadirCount + $terlambatCount) > 0) {
                    $punctualityRate = round(($hadirCount / ($hadirCount + $terlambatCount)) * 100, 1);
                }

                // 7 Kebiasaan Anak Hebat Hari Ini
                $habits = Habit::orderBy('order_number')->get();
                $todayHabitLogs = HabitDailyLog::where('student_id', $student->id)
                    ->where('date', $today)
                    ->get()
                    ->keyBy('habit_id');

                // Prestasi Terverifikasi (Lengkap dengan relasi kategori & butir)
                $achievements = $student->achievements()
                    ->with(['category', 'item'])
                    ->where('status', 'DIVERIFIKASI')
                    ->orderByDesc('date')
                    ->get();

                // Pelanggaran Terverifikasi (Lengkap dengan relasi kategori & butir)
                $violations = $student->violations()
                    ->with(['category', 'item'])
                    ->where('status', 'DIVERIFIKASI')
                    ->orderByDesc('date')
                    ->get();

                // Catatan Bimbingan / Konseling
                $guidanceRecords = $student->guidanceRecords()
                    ->with('counselor')
                    ->orderByDesc('date')
                    ->get();

                // Perhitungan Rangking Prestasi Siswa Secara Keseluruhan (Se-Sekolah & Se-Kelas)
                $studentAchPoints = $student->totalAchievementPoints();
                $totalStudentsCount = Student::where('is_active', true)->count();

                $studentsWithMorePoints = Student::where('is_active', true)
                    ->whereRaw('(SELECT COALESCE(SUM(points), 0) FROM achievements WHERE achievements.student_id = students.id AND achievements.status = ?) > ?', ['DIVERIFIKASI', $studentAchPoints])
                    ->count();
                $overallRank = $studentsWithMorePoints + 1;

                if ($student->class_id) {
                    $classStudentsCount = Student::where('class_id', $student->class_id)
                        ->where('is_active', true)
                        ->count();

                    $classStudentsWithMorePoints = Student::where('class_id', $student->class_id)
                        ->where('is_active', true)
                        ->whereRaw('(SELECT COALESCE(SUM(points), 0) FROM achievements WHERE achievements.student_id = students.id AND achievements.status = ?) > ?', ['DIVERIFIKASI', $studentAchPoints])
                        ->count();
                    $classRank = $classStudentsWithMorePoints + 1;
                }

                // Sintesis Analisis Perkembangan Siswa
                $activeYear = AcademicYear::where('is_active', true)->first();
                $defaultStart = $activeYear?->start_date ? $activeYear->start_date->toDateString() : Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString();
                $latestAiRaport = null;
                $aiAnalysis = $this->aiService->analyzeStudent($student, $defaultStart, $today);

                // Rekapitulasi Progres 7 KAIH Komprehensif
                $allHabitLogs = HabitDailyLog::where('student_id', $student->id)->get();
                $habitStatsSummary = $habits->map(function ($habit) use ($allHabitLogs, $todayHabitLogs) {
                    $logsForHabit = $allHabitLogs->where('habit_id', $habit->id);
                    $totalLogs = $logsForHabit->count();
                    $completedCount = $logsForHabit->where('is_completed', true)->count();
                    $rate = $totalLogs > 0 ? round(($completedCount / $totalLogs) * 100, 1) : 0.0;
                    $todayLog = $todayHabitLogs->get($habit->id);

                    return [
                        'id' => $habit->id,
                        'name' => $habit->title ?? $habit->name,
                        'description' => $habit->description,
                        'target_time' => $habit->target_time,
                        'order_number' => $habit->order_number,
                        'total_logs' => $totalLogs,
                        'completed_count' => $completedCount,
                        'rate' => $rate,
                        'today_completed' => (bool) ($todayLog && $todayLog->is_completed),
                        'today_time' => $todayLog?->logged_time ? substr($todayLog->logged_time, 0, 5) : null,
                    ];
                });

                // Rapor Kurnas & Capaian Akademik (Permendikdasmen No. 13 Tahun 2025)
                if ($isKurnasPublishedToStudents) {
                    $kurnasScores = KurnasCourseScore::where('student_id', $student->id)
                        ->when($kurnasSetting?->semester, fn ($q, $sem) => $q->where('semester', $sem))
                        ->when($kurnasSetting?->academic_year_id, function ($q, $ayId) use ($student, $kurnasSetting): void {
                            if (KurnasCourseScore::where('student_id', $student->id)
                                ->when($kurnasSetting?->semester, fn ($sq, $sem) => $sq->where('semester', $sem))
                                ->where('academic_year_id', $ayId)
                                ->exists()) {
                                $q->where('academic_year_id', $ayId);
                            }
                        })
                        ->whereNotNull('score')
                        ->with(['courseClass.subject', 'courseClass.teacher'])
                        ->get()
                        ->unique(fn ($sc) => $sc->courseClass?->subject_id ?? $sc->id)
                        ->values();
                    $kurnasAverage = $kurnasScores->isNotEmpty() ? round((float) $kurnasScores->avg('score'), 1) : null;
                    $kurnasHomeroom = KurnasHomeroomRecord::where('student_id', $student->id)
                        ->when($kurnasSetting?->semester, fn ($q, $sem) => $q->where('semester', $sem))
                        ->latest()
                        ->first();
                    $kurnasP5Projects = KurnasCocurricularScore::where('student_id', $student->id)
                        ->with('project')
                        ->get();
                    if (Schema::hasTable('kurnas_transcripts')) {
                        $kurnasTranscript = KurnasTranscript::where('student_id', $student->id)
                            ->latest('id')
                            ->first();
                    }
                } else {
                    $kurnasScores = collect();
                    $kurnasAverage = null;
                    $kurnasHomeroom = null;
                    $kurnasP5Projects = collect();
                    $kurnasTranscript = null;
                }

                // Hasil Asesmen Psikotes, Konseling, Panggilan Orang Tua & Kunjungan Rumah BK
                $bkPsychologicalResults = BkPsychologicalTestResult::where('student_id', $student->id)
                    ->with('test')
                    ->latest('taken_at')
                    ->get();
                $bkCounselingSessions = BkCounselingSession::where('student_id', $student->id)
                    ->with('counselor')
                    ->latest('date')
                    ->get();
                if (Schema::hasTable('bk_parent_calls')) {
                    $bkParentCalls = BkParentCall::where('student_id', $student->id)
                        ->with('counselor')
                        ->orderByDesc('call_date')
                        ->take(10)
                        ->get();
                }
                if (Schema::hasTable('bk_home_visits')) {
                    $bkHomeVisits = BkHomeVisit::where('student_id', $student->id)
                        ->with(['counselor', 'homeroom'])
                        ->orderByDesc('visit_date')
                        ->take(10)
                        ->get();
                }

                // Perizinan Keluar Sekolah Sementara & Izin Pulang Cepat
                if (Schema::hasTable('early_leave_requests')) {
                    $earlyLeaveRequests = EarlyLeaveRequest::where('student_id', $student->id)
                        ->orderByDesc('date')
                        ->orderByDesc('leave_time')
                        ->take(15)
                        ->get();
                    $todayEarlyLeaves = $earlyLeaveRequests
                        ->filter(fn ($el) => $el->date?->toDateString() === $today);
                }
                if (Schema::hasTable('school_exit_permits') && Schema::hasTable('school_exit_permit_students')) {
                    $schoolExitPermits = SchoolExitPermit::whereHas('students', fn ($q) => $q->where('students.id', $student->id))
                        ->orderByDesc('date')
                        ->orderByDesc('out_time')
                        ->take(15)
                        ->get();
                    $todayExitPermits = $schoolExitPermits
                        ->filter(fn ($sp) => $sp->date?->toDateString() === $today);
                }

                // LMS Pembelajaran (Tugas, Pengumpulan, Kuis), CBT & Program Remedial/Pengayaan
                $courseClassIds = $student->class_id
                    ? CourseClass::where('class_id', $student->class_id)->pluck('id')
                    : collect();

                if ($courseClassIds->isNotEmpty() && Schema::hasTable('lms_assignments')) {
                    $submissionMap = Schema::hasTable('lms_assignment_submissions')
                        ? LmsAssignmentSubmission::where('student_id', $student->id)->get()->keyBy('assignment_id')
                        : collect();

                    $lmsAssignments = LmsAssignment::whereIn('course_class_id', $courseClassIds)
                        ->with(['courseClass.subject', 'courseClass.teacher'])
                        ->orderByDesc('due_date')
                        ->orderByDesc('id')
                        ->take(20)
                        ->get()
                        ->map(function ($assignment) use ($submissionMap, $now) {
                            $sub = $submissionMap->get($assignment->id);
                            $dueAt = $assignment->due_date ? Carbon::parse($assignment->due_date, 'Asia/Jakarta') : null;
                            $statusKey = 'pending';
                            $statusLabel = 'Belum Dikumpulkan';

                            if ($sub) {
                                if ($sub->score !== null || $sub->graded_at !== null) {
                                    $statusKey = 'graded';
                                    $statusLabel = 'Sudah Dinilai';
                                } else {
                                    $statusKey = 'submitted';
                                    $statusLabel = 'Sudah Dikumpulkan';
                                }
                            } elseif ($dueAt && $dueAt->lt($now)) {
                                $statusKey = 'overdue';
                                $statusLabel = 'Melewati Batas Waktu';
                            }

                            return [
                                'assignment' => $assignment,
                                'submission' => $sub,
                                'status_key' => $statusKey,
                                'status_label' => $statusLabel,
                                'due_at' => $dueAt,
                            ];
                        });

                    if (Schema::hasTable('lms_quizzes')) {
                        $attemptMap = Schema::hasTable('lms_quiz_attempts')
                            ? LmsQuizAttempt::where('student_id', $student->id)->get()->keyBy('quiz_id')
                            : collect();

                        $lmsQuizzes = LmsQuiz::whereIn('course_class_id', $courseClassIds)
                            ->where('is_published', true)
                            ->with(['courseClass.subject'])
                            ->orderByDesc('id')
                            ->take(15)
                            ->get()
                            ->map(function ($quiz) use ($attemptMap) {
                                $attempt = $attemptMap->get($quiz->id);

                                return [
                                    'quiz' => $quiz,
                                    'attempt' => $attempt,
                                    'is_completed' => (bool) ($attempt && $attempt->completed_at),
                                    'score' => $attempt?->score,
                                    'is_passed' => $attempt?->is_passed,
                                ];
                            });
                    }

                    if (Schema::hasTable('remediation_enrichment_plans')) {
                        $remediationPlans = RemediationEnrichmentPlan::whereIn('course_class_id', $courseClassIds)
                            ->with(['courseClass.subject', 'teacher', 'objective'])
                            ->orderByDesc('scheduled_date')
                            ->get()
                            ->filter(function ($plan) use ($student) {
                                $ids = array_map('intval', (array) ($plan->student_ids ?? []));

                                return empty($ids) || in_array((int) $student->id, $ids, true);
                            })
                            ->take(12)
                            ->values();
                    }

                    if (Schema::hasTable('lms_subject_attendance_logs')) {
                        $lmsAttendanceLogs = LmsSubjectAttendanceLog::where('student_id', $student->id)
                            ->with(['attendance.courseClass.subject', 'attendance.courseClass.teacher'])
                            ->orderByDesc('recorded_at')
                            ->orderByDesc('id')
                            ->take(15)
                            ->get();
                    }
                    if (Schema::hasTable('lms_material_reads')) {
                        $lmsMaterialReadsCount = LmsMaterialRead::where('student_id', $student->id)->count();
                    }
                    if (Schema::hasTable('lms_course_teacher_reflections')) {
                        $lmsReflections = LmsCourseTeacherReflection::where('student_id', $student->id)
                            ->with(['courseClass.subject', 'teacher'])
                            ->orderByDesc('reflection_date')
                            ->orderByDesc('id')
                            ->take(10)
                            ->get();
                    }

                    $gradedScores = $lmsAssignments->pluck('submission.score')->filter(fn ($v) => $v !== null);
                    $lmsStats = [
                        'total_assignments' => $lmsAssignments->count(),
                        'submitted' => $lmsAssignments->whereIn('status_key', ['submitted', 'graded'])->count(),
                        'pending' => $lmsAssignments->whereIn('status_key', ['pending', 'overdue'])->count(),
                        'graded' => $lmsAssignments->where('status_key', 'graded')->count(),
                        'avg_score' => $gradedScores->isNotEmpty() ? round((float) $gradedScores->avg(), 1) : null,
                        'quiz_count' => $lmsQuizzes->count(),
                        'quiz_completed' => $lmsQuizzes->where('is_completed', true)->count(),
                        'subject_attendance_count' => $lmsAttendanceLogs->count(),
                        'subject_present_count' => $lmsAttendanceLogs->filter(
                            fn ($log) => in_array(strtoupper((string) $log->status), ['HADIR', 'PRESENT', 'TERLAMBAT'], true)
                        )->count(),
                        'material_reads_count' => $lmsMaterialReadsCount,
                        'reflections_count' => $lmsReflections->count(),
                    ];
                }

                // Ujian Online (CBT) Siswa
                if (Schema::hasTable('cbt_sessions')) {
                    $cbtSessions = CbtSession::where('student_id', $student->id)
                        ->with(['exam.subject'])
                        ->orderByDesc('id')
                        ->take(12)
                        ->get();
                }

                // Rapor Nilai Ekstrakurikuler & Beasiswa / PIP
                if ($isKurnasPublishedToStudents && Schema::hasTable('kurnas_extracurricular_scores')) {
                    $extraKurnasScores = KurnasExtracurricularScore::where('student_id', $student->id)
                        ->when($kurnasSetting?->semester, fn ($q, $sem) => $q->where('semester', $sem))
                        ->with('extracurricular')
                        ->latest('id')
                        ->get();
                }
                $scholarships = $student->scholarships ?? collect();

                // Aktivitas Literasi, Kunjungan & Peminjaman Perpustakaan Sekolah
                $libraryLoans = LibraryLoan::where(function ($q) use ($student) {
                    if ($student->user_id) {
                        $q->where('user_id', $student->user_id);
                    }
                    $q->orWhere('member_id', $student->id);
                })
                    ->with('book')
                    ->orderByDesc('loan_date')
                    ->take(15)
                    ->get();

                $libraryActiveLoansCount = $libraryLoans
                    ->filter(fn ($l) => ! in_array(strtoupper((string) $l->status), ['RETURNED', 'DIKEMBALIKAN'], true))
                    ->count();
                $libraryOverdueCount = $libraryLoans
                    ->filter(function ($l) use ($now) {
                        if (in_array(strtoupper((string) $l->status), ['RETURNED', 'DIKEMBALIKAN'], true)) {
                            return false;
                        }

                        return $l->due_date && Carbon::parse($l->due_date, 'Asia/Jakarta')->lt($now->copy()->startOfDay());
                    })
                    ->count();

                if (Schema::hasTable('library_visitors')) {
                    $libraryVisitsCount = LibraryVisitor::where('student_id', $student->id)->count();
                    $libraryVisits = LibraryVisitor::where('student_id', $student->id)
                        ->orderByDesc('visited_at')
                        ->take(8)
                        ->get();
                }

                // Jadwal Pelajaran Mingguan & Agenda KBM Kelas
                $classSchedules = $student->class_id
                    ? CourseClass::where('class_id', $student->class_id)
                        ->with(['subject', 'teacher'])
                        ->orderBy('day_of_week')
                        ->orderBy('start_time')
                        ->get()
                    : collect();

                $classAgendas = $student->schoolClass
                    ? ClassLearningAgenda::where('rombel', $student->schoolClass->name)
                        ->orderByDesc('date')
                        ->take(15)
                        ->get()
                    : collect();

                // Master Jadwal KBM Terpublikasi (Kurikulum -> Single Source of Truth)
                $dayMapIndo = [
                    1 => 'Senin',
                    2 => 'Selasa',
                    3 => 'Rabu',
                    4 => 'Kamis',
                    5 => 'Jumat',
                    6 => 'Sabtu',
                    0 => 'Minggu',
                ];
                $todayIndonesianDay = $dayMapIndo[$now->dayOfWeek] ?? 'Senin';
                if (Schema::hasTable('curriculum_timetables')) {
                    $activeTimetable = CurriculumTimetable::activePublished();
                    if ($activeTimetable) {
                        $masterTimetablePeriods = $activeTimetable->periods()
                            ->orderBy('sort_order')
                            ->get();
                        if ($student->class_id) {
                            $masterTimetableEntries = CurriculumTimetableEntry::where('timetable_id', $activeTimetable->id)
                                ->where('school_class_id', $student->class_id)
                                ->with(['subject:id,name,code', 'teacher:id,name', 'period'])
                                ->orderBy('period_number')
                                ->get();
                        }
                    }
                }

                // Status Partisipasi E-Voting OSIS / MPK / Ekskul (Rahasia Pemilih Tetap Terjaga)
                if (Schema::hasTable('elections')) {
                    $participatedElectionIds = Schema::hasTable('election_participations')
                        ? ElectionParticipation::where('student_id', $student->id)->pluck('election_id')->all()
                        : [];
                    $activeElections = Election::whereIn('status', [Election::STATUS_ACTIVE, Election::STATUS_CLOSED])
                        ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                        ->orderByDesc('id')
                        ->take(4)
                        ->get()
                        ->map(function ($election) use ($participatedElectionIds, $now) {
                            $election->has_student_voted = in_array($election->id, $participatedElectionIds, true);
                            $election->effective_state = $election->getEffectiveState($now);

                            return $election;
                        });
                }

                $homeroomTeacher = $student->schoolClass?->homeroomTeacher;
                $bkCounselor = Teacher::whereHas('user', function ($q) {
                    $q->where('role', 'bk')->orWhere('roles', 'like', '%"bk"%');
                })->first();

                // Ringkasan Peringatan & Pemberitahuan Penting Hari Ini untuk Orang Tua
                if (! $todayAttendance) {
                    $parentAlerts[] = [
                        'tone' => 'warning',
                        'icon' => '⏰',
                        'title' => 'Belum Ada Presensi Masuk Hari Ini',
                        'detail' => 'Sistem belum mencatat kedatangan ananda hari ini.',
                        'tab' => 'attendance',
                    ];
                } elseif ($todayAttendance->status === 'TERLAMBAT') {
                    $parentAlerts[] = [
                        'tone' => 'warning',
                        'icon' => '⏱️',
                        'title' => 'Tercatat Terlambat Masuk ('.substr((string) $todayAttendance->time, 0, 5).' WIB)',
                        'detail' => 'Mohon perhatian orang tua untuk ketepatan waktu berangkat sekolah.',
                        'tab' => 'attendance',
                    ];
                }

                if ($todayExitPermits->isNotEmpty()) {
                    $latestExit = $todayExitPermits->first();
                    $exitStatusText = $latestExit->security_checked_in_at
                        ? 'Sudah kembali ke sekolah pada '.$latestExit->security_checked_in_at->format('H:i').' WIB'
                        : ($latestExit->security_checked_out_at
                            ? 'Tercatat keluar gerbang pada '.$latestExit->security_checked_out_at->format('H:i').' WIB'
                            : 'Status: '.$latestExit->status.' ('.($latestExit->out_time ? substr((string) $latestExit->out_time, 0, 5).' WIB' : '-').')');
                    $parentAlerts[] = [
                        'tone' => 'info',
                        'icon' => '🚪',
                        'title' => 'Izin Keluar Lingkungan Sekolah Hari Ini',
                        'detail' => ($latestExit->purpose ?: 'Keperluan').' — '.$exitStatusText,
                        'tab' => 'permits',
                    ];
                }

                if ($todayEarlyLeaves->isNotEmpty()) {
                    $latestLeave = $todayEarlyLeaves->first();
                    $parentAlerts[] = [
                        'tone' => 'warning',
                        'icon' => '⚡',
                        'title' => 'Izin Pulang Cepat Hari Ini ('.$latestLeave->status.')',
                        'detail' => ($latestLeave->reason ?: 'Pulang lebih awal').($latestLeave->pickup_name ? ' • Dijemput: '.$latestLeave->pickup_name : ''),
                        'tab' => 'permits',
                    ];
                }

                if ($bkParentCalls->isNotEmpty()) {
                    $latestCall = $bkParentCalls->first();
                    $parentAlerts[] = [
                        'tone' => 'danger',
                        'icon' => '📣',
                        'title' => 'Terdapat Catatan Pemanggilan Orang Tua / Wali (BK)',
                        'detail' => ($latestCall->call_date?->translatedFormat('d M Y') ?? '-').' — '.$latestCall->reason,
                        'tab' => 'counseling',
                    ];
                }

                if (($lmsStats['pending'] ?? 0) > 0) {
                    $parentAlerts[] = [
                        'tone' => 'info',
                        'icon' => '📚',
                        'title' => $lmsStats['pending'].' Tugas LMS Belum Dikumpulkan',
                        'detail' => 'Pantau rincian tugas dan tenggat pengumpulan di tab LMS, CBT & Tugas.',
                        'tab' => 'lms',
                    ];
                }

                if ($remediationPlans->where('type', 'remedial')->isNotEmpty()) {
                    $parentAlerts[] = [
                        'tone' => 'warning',
                        'icon' => '🎯',
                        'title' => 'Terjadwal Program Remedial Mapel',
                        'detail' => 'Dampingi ananda mengikuti remedial sesuai jadwal guru pengampu.',
                        'tab' => 'lms',
                    ];
                }

                if ($libraryOverdueCount > 0) {
                    $parentAlerts[] = [
                        'tone' => 'danger',
                        'icon' => '📕',
                        'title' => $libraryOverdueCount.' Buku Perpustakaan Melewati Jatuh Tempo',
                        'detail' => 'Mohon ingatkan ananda segera mengembalikan buku ke perpustakaan.',
                        'tab' => 'library',
                    ];
                }

                // Saran Khusus Pendampingan Orang Tua / Wali di Rumah dari Hasil Raport AI Terbaru
                $rawParentAdvice = $latestAiRaport?->rekomendasi['orang_tua']['actions']
                    ?? ($aiAnalysis['rekomendasi']['orang_tua']['actions'] ?? null);

                $parentAdvice = is_array($rawParentAdvice) && ! empty($rawParentAdvice)
                    ? $rawParentAdvice
                    : [
                        'Dampingi anak secara konsisten dalam rutinitas pagi (bangun sebelum subuh & sarapan sehat) dan waktu tidur malam maksimal pukul 22.00 WIB demi menjaga kebugaran tubuh.',
                        'Luangkan waktu 10-15 menit setiap hari untuk berdialog hangat dengan penuh empati mengenai kegiatan sekolah, tantangan belajar, dan perasaan ananda.',
                        'Dukung dan apresiasi pembiasaan ibadah shalat fardhu berjamaah, Shalat Dhuha, serta murajaah hafalan Al-Qur\'an Juz 30 bersama keluarga di rumah.',
                        'Bimbing anak mematuhi tata tertib sekolah serta salurkan minat dan bakat positifnya secara produktif melalui kegiatan positif madrasah.',
                    ];
            } else {
                $latestAiRaport = null;
                $habitStatsSummary = collect();
                $parentAdvice = [];
                $kurnasScores = collect();
                $kurnasAverage = null;
                $kurnasHomeroom = null;
                $kurnasP5Projects = collect();
                $bkPsychologicalResults = collect();
                $bkCounselingSessions = collect();
                $libraryLoans = collect();
                $classSchedules = collect();
                $classAgendas = collect();
                $homeroomTeacher = null;
                $bkCounselor = null;
                $errorMessage = "Siswa dengan NISN '{$nisn}' tidak ditemukan. Mohon periksa kembali nomor NISN yang Anda masukkan atau hubungi wali kelas/pihak sekolah.";
            }
        } else {
            $latestAiRaport = null;
            $habitStatsSummary = collect();
            $parentAdvice = [];
            $kurnasScores = collect();
            $kurnasAverage = null;
            $kurnasHomeroom = null;
            $kurnasP5Projects = collect();
            $bkPsychologicalResults = collect();
            $bkCounselingSessions = collect();
            $libraryLoans = collect();
            $classSchedules = collect();
            $classAgendas = collect();
            $homeroomTeacher = null;
            $bkCounselor = null;
        }

        return view('public.parent_portal', compact(
            'latestAiRaport',
            'habitStatsSummary',
            'parentAdvice',
            'nisn',
            'student',
            'isFemale',
            'hasExtracurriculars',
            'extraStats',
            'periodExtraAttendances',
            'targetGrade',
            'targetSurahsCount',
            'completedSurahsCount',
            'tahfidzProgressPct',
            'gradeSurahsWithStatus',
            'gradeSurahs',
            'allStudentTahfidzRecords',
            'tadarusLogs',
            'tadarusStats',
            'tadarusStatusLabels',
            'todayAttendance',
            'recentAttendances',
            'attendanceStats',
            'attendanceRate',
            'punctualityRate',
            'habits',
            'todayHabitLogs',
            'achievements',
            'violations',
            'guidanceRecords',
            'overallRank',
            'totalStudentsCount',
            'classRank',
            'classStudentsCount',
            'aiAnalysis',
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
            'errorMessage',
            'kurnasScores',
            'kurnasAverage',
            'kurnasHomeroom',
            'kurnasP5Projects',
            'kurnasSetting',
            'isKurnasPublishedToStudents',
            'bkPsychologicalResults',
            'bkCounselingSessions',
            'libraryLoans',
            'classSchedules',
            'classAgendas',
            'homeroomTeacher',
            'bkCounselor',
            'schoolSetting',
            'schoolName',
            'portalLogoUrl',
            'activeTab',
            'earlyLeaveRequests',
            'schoolExitPermits',
            'todayEarlyLeaves',
            'todayExitPermits',
            'lmsAssignments',
            'lmsQuizzes',
            'lmsStats',
            'cbtSessions',
            'remediationPlans',
            'bkParentCalls',
            'bkHomeVisits',
            'extraKurnasScores',
            'libraryVisits',
            'libraryVisitsCount',
            'libraryActiveLoansCount',
            'libraryOverdueCount',
            'scholarships',
            'parentAlerts',
            'kurnasTranscript',
            'lmsAttendanceLogs',
            'lmsMaterialReadsCount',
            'lmsReflections',
            'activeTimetable',
            'masterTimetablePeriods',
            'masterTimetableEntries',
            'todayIndonesianDay',
            'activeElections'
        ));
    }
}
